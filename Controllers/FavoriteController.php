<?php

namespace App\Controllers;

use App\Models\Favorite;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\View;

/**
 * Favoris de l'utilisateur connecté.
 *
 * Avec JavaScript, le cœur appelle POST /api/favorites : la page n'est pas rechargée.
 * Sans JavaScript, le cœur envoie le formulaire POST /shops/{id}/favorite, puis on revient à la page d'origine.
 */
class FavoriteController extends Controller
{
    /** On ne met pas sa propre crèmerie dans ses favoris. */
    private const MESSAGE_PROPRIETAIRE = 'Vous ne pouvez pas ajouter votre propre crèmerie à vos favoris.';

    /**
     * GET /shops/favorites : crèmeries favorites du client connecté.
     */
    public function index(): void
    {
        Auth::exigerConnexion();

        $shop = new Shop();
        $cremeries = $shop->selectFavoris(Auth::id());

        View::render('shops/favorites', [
            'menu'    => 'favorites',
            'shops'   => $cremeries,
            'favoris' => array_map(fn ($cremerie) => (int) $cremerie['id'], $cremeries),
        ]);
    }

    /**
     * POST /shops/{id}/favorite : ajoute ou retire la crèmerie.
     */
    public function toggle(int $id): void
    {
        Auth::exigerConnexion();

        $retour = $this->adresseInterne($_POST['retour'] ?? null, '/shops/' . $id);
        $this->verifierJeton($retour);

        $cremerie = (new Shop())->selectId($id);

        if (!$cremerie) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        $favorite = new Favorite();
        $ajoute = !$favorite->estFavori(Auth::id(), $id);

        if ($ajoute && $this->estProprietaire($cremerie)) {
            Session::ajouterMessage('erreur', self::MESSAGE_PROPRIETAIRE);
            View::redirect($retour);
        }

        $this->enregistrer($favorite, $id, $ajoute);

        Session::ajouterMessage('succes', $this->message($cremerie['name'], $ajoute));
        View::redirect($retour);
    }

    /**
     * POST /api/favorites : met la crèmerie dans l'état demandé (fetch).
     * Reçoit : { "shop_id": 3, "favori": true }   (true : ajouter, false : retirer)
     * Retourne : { "shop_id": 3, "favori": true, "message": "..." }
     */
    public function updateApi(): void
    {
        $this->exigerConnexionApi();
        $this->verifierJetonApi();

        $donnees = $this->donneesJson();
        $shopId = filter_var($donnees['shop_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $favori = $donnees['favori'] ?? null;

        if ($shopId === false || !is_bool($favori)) {
            $this->erreurApi(400, 'La demande doit contenir shop_id (nombre entier) et favori (true ou false).');
        }

        $cremerie = (new Shop())->selectId($shopId);

        if (!$cremerie) {
            $this->erreurApi(404, 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        if ($favori && $this->estProprietaire($cremerie)) {
            $this->erreurApi(403, self::MESSAGE_PROPRIETAIRE);
        }

        $this->enregistrer(new Favorite(), $shopId, $favori);

        View::json([
            'shop_id' => $shopId,
            'favori'  => $favori,
            'message' => $this->message($cremerie['name'], $favori),
        ]);
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    /**
     * Vrai si l'utilisateur connecté est l'administrateur de la crèmerie.
     */
    private function estProprietaire(array $cremerie): bool
    {
        return (int) $cremerie['owner_id'] === Auth::id();
    }

    /**
     * Ajoute ou retire la crèmerie des favoris de l'utilisateur connecté.
     */
    private function enregistrer(Favorite $favorite, int $shopId, bool $ajouter): void
    {
        if ($ajouter) {
            $favorite->ajouter(Auth::id(), $shopId);
        } else {
            $favorite->retirer(Auth::id(), $shopId);
        }
    }

    private function message(string $nom, bool $ajoute): string
    {
        return $ajoute
            ? '« ' . $nom . ' » a été ajoutée à vos favoris.'
            : '« ' . $nom . ' » a été retirée de vos favoris.';
    }
}
