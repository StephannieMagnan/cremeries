<?php

namespace App\Controllers;

use App\Models\Review;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\Validator;
use App\Providers\View;

/**
 * Avis des clients sur une crèmerie.
 *
 * Seul un client connecté peut donner un avis, une fois par crèmerie;
 * note de 1 à 5 et commentaire de 10 à 500 caractères.
 *
 * Avec JavaScript, le formulaire appelle POST /api/shops/{id}/reviews :
 * l'avis apparaît sur la page sans rechargement et le formulaire est retiré.
 * Sans JavaScript, le formulaire est envoyé à POST /shops/{id}/reviews, puis la fiche est réaffichée.
 */
class ReviewController extends Controller
{
    /**
     * POST /shops/{id}/reviews : enregistre l'avis (formulaire, sans JavaScript).
     */
    public function store(int $id): void
    {
        Auth::exigerConnexion();

        $fiche = '/shops/' . $id;
        $this->verifierJeton($fiche . '#titre-avis');

        if (!(new Shop())->selectId($id)) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        $refus = $this->refus($id);

        if ($refus !== null) {
            Session::ajouterMessage('erreur', $refus['message']);
            View::redirect($fiche . '#titre-avis');
        }

        $donnees = $this->donneesFormulaire();
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            // Les erreurs et les valeurs sont réaffichées dans le formulaire de la fiche (ShopController::show)
            $_SESSION['formulaire_avis'][$id] = [
                'erreurs' => $erreurs,
                'valeurs' => ['rating' => $donnees['rating'] ?? '', 'comment' => $donnees['comment'] ?? ''],
            ];
            Session::ajouterMessage('erreur', 'Votre avis n\'a pas été enregistré. Corrigez les champs indiqués.');
            View::redirect($fiche . '#titre-donner-avis');
        }

        $this->enregistrer($id, $donnees);

        Session::ajouterMessage('succes', 'Merci! Votre avis a été publié.');
        View::redirect($fiche . '#titre-avis');
    }

    /**
     * POST /api/shops/{id}/reviews : enregistre l'avis (fetch).
     * Reçoit : { "rating": 5, "comment": "..." }
     * Retourne (201) : { "message": "...", "avis": {...}, "note": { "rating": 4.5, "reviews_count": 2 } }
     */
    public function storeApi(int $id): void
    {
        $this->exigerConnexionApi();
        $this->verifierJetonApi();

        if (!(new Shop())->selectId($id)) {
            $this->erreurApi(404, 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        $refus = $this->refus($id);

        if ($refus !== null) {
            $this->erreurApi($refus['code'], $refus['message']);
        }

        $donnees = $this->donneesJson();
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            $this->erreurApi(422, 'Votre avis n\'a pas été enregistré. Corrigez les champs indiqués.', $erreurs);
        }

        $review = new Review();
        $avis = $review->selectAvecAuteur($this->enregistrer($id, $donnees));

        View::json([
            'message' => 'Merci! Votre avis a été publié.',
            'avis'    => [
                'id'         => (int) $avis['id'],
                'author'     => $avis['author'],
                'rating'     => (int) $avis['rating'],
                'comment'    => $avis['comment'],
                'created_at' => $avis['created_at'],
            ],
            'note'    => $review->resume($id),
        ], 201);
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    /**
     * Raison pour laquelle l'utilisateur connecté ne peut pas donner d'avis, ou null s'il le peut.
     * Retourne ['code' => code HTTP, 'message' => ...].
     */
    private function refus(int $shopId): ?array
    {
        if (!Auth::aLeRole(Auth::ROLE_CLIENT)) {
            return ['code' => 403, 'message' => 'Seuls les clients peuvent donner un avis.'];
        }

        if ((new Review())->aDejaDonne(Auth::id(), $shopId)) {
            return ['code' => 409, 'message' => 'Vous avez déjà donné votre avis sur cette crèmerie.'];
        }

        return null;
    }

    private function valider(array $donnees): array
    {
        // Seulement du texte ou des nombres 
        $donnees = [
            'rating'  => is_scalar($donnees['rating'] ?? null) ? (string) $donnees['rating'] : '',
            'comment' => is_string($donnees['comment'] ?? null) ? $donnees['comment'] : '',
        ];

        $validateur = new Validator($donnees);

        $validateur->champ('rating', 'La note')->requis('Choisissez une note de 1 à 5 étoiles.')->entier()->entre(1, 5);
        $validateur->champ('comment', 'Le commentaire')->requis()
            ->min(Review::COMMENTAIRE_MIN)->max(Review::COMMENTAIRE_MAX);

        return $validateur->erreurs();
    }

    /**
     * Enregistre l'avis du client connecté et retourne son identifiant.
     */
    private function enregistrer(int $shopId, array $donnees): int
    {
        $review = new Review();

        return (int) $review->insert([
            'user_id' => Auth::id(),
            'shop_id' => $shopId,
            'rating'  => (int) $donnees['rating'],
            'comment' => trim((string) $donnees['comment']),
        ]);
    }
}
