<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Province;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\MotDePasse;
use App\Providers\View;

/**
 * API JSON appelée par le JavaScript (fetch).
 *
 * Format des réponses :
 *   - succès : les données demandées;
 *   - erreur : { "erreur": "message" } ( « erreurs » : champ => message) avec un code HTTP 400, 401, 403, 404, 405, 409, 422 ou 500.
 * Les favoris et les avis sont dans FavoriteController et ReviewController.
 */
class ApiController extends Controller
{
    /**
     * GET /api/stores : recherche, filtres et tri des crèmeries de l'accueil.
     *
     * Paramètres : q, province_id, city_id, min_rating (1 à 5),
     * sort (name, name_desc, rating ou proximity), latitude et longitude, page.
     *
     * Retourne : { "total": 13, "page": 1, "pages": 2, "par_page": 9, "criteres": {...}, "shops": [ {...}, ... ] }
     */
    public function stores(): void
    {
        $lecture = $this->filtresRecherche($_GET);

        if (!empty($lecture['erreurs'])) {
            $this->erreurApi(400, reset($lecture['erreurs']), $lecture['erreurs']);
        }

        $page = 1;
        if (($_GET['page'] ?? '') !== '') {
            $page = filter_var($_GET['page'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($page === false) {
                $this->erreurApi(400, 'Le numéro de page doit être un nombre entier positif.', ['page' => 'Le numéro de page doit être un nombre entier positif.']);
            }
        }

        $filtres = $lecture['filtres'];
        $parPage = AccueilController::PAR_PAGE;
        $shop = new Shop();
        $resultat = $shop->rechercher($filtres, $page, $parPage);
        $nombrePages = max(1, (int) ceil($resultat['total'] / $parPage));

        // Une page trop loin retourne la dernière page
        if ($page > $nombrePages) {
            $page = $nombrePages;
            $resultat = $shop->rechercher($filtres, $page, $parPage);
        }

        $favoris = $this->favorisUtilisateur();

        View::json([
            'total'    => $resultat['total'],
            'page'     => $page,
            'pages'    => $nombrePages,
            'par_page' => $parPage,
            'criteres' => (object) AccueilController::parametresAdresse($filtres), // objet JSON, même vide
            'shops'    => array_map(fn ($cremerie) => $this->carteJson($cremerie, $favoris), $resultat['shops']),
        ]);
    }

    /**
     * POST /api/cities
     * Reçoit : { "province_id": 1 }
     * Retourne : [ { "id": 12, "name": "Sherbrooke" }, ... ]
     */
    public function cities(): void
    {
        $donnees = $this->donneesJson();
        $provinceId = filter_var($donnees['province_id'] ?? null, FILTER_VALIDATE_INT);

        if ($provinceId === false || $provinceId <= 0) {
            View::json(['erreur' => 'L\'identifiant de la province est manquant ou invalide.'], 400);
            return;
        }

        $province = new Province();

        if (!$province->selectId($provinceId)) {
            View::json(['erreur' => 'Cette province n\'existe pas.'], 404);
            return;
        }

        $city = new City();
        $villes = array_map(fn ($ville) => [
            'id'   => (int) $ville['id'],
            'name' => $ville['name'],
        ], $city->selectParProvince($provinceId));

        View::json($villes);
    }

    /**
     * POST /api/account/password/validate
     * Reçoit : { "password": "..." }
     * Retourne : { "valide": false, "criteres": [ { "cle": "longueur", "libelle": "...", "rempli": true }, ... ] }
     * Le mot de passe n'est pas enregistré.
     */
    public function validatePassword(): void
    {
        $donnees = $this->donneesJson();
        $motDePasse = $donnees['password'] ?? null;

        if (!is_string($motDePasse)) {
            View::json(['erreur' => 'Le mot de passe est manquant.'], 400);
            return;
        }

        View::json([
            'valide'   => MotDePasse::estValide($motDePasse),
            'criteres' => MotDePasse::criteres($motDePasse),
        ]);
    }

    /* ------------------------------------------------------------
       Outils
      ------------------------------------------------------------ */

    /**
     * Données d'une carte de crèmerie envoyées au JavaScript.
     */
    private function carteJson(array $cremerie, array $favoris): array
    {
        return [
            'id'            => (int) $cremerie['id'],
            'name'          => $cremerie['name'],
            'description'   => $cremerie['description'],
            'address'       => $cremerie['address'],
            'city'          => $cremerie['city'],
            'province_code' => $cremerie['province_code'],
            'image_url'     => View::urlImage($cremerie['image_url']),
            'rating'        => $cremerie['rating'] !== null ? (float) $cremerie['rating'] : null,
            'reviews_count' => (int) $cremerie['reviews_count'],
            'distance_km'   => isset($cremerie['distance_km']) ? (float) $cremerie['distance_km'] : null,
            'favori'        => in_array((int) $cremerie['id'], $favoris, true),
            // vrai pour l'administrateur de la crèmerie : pas de cœur (recherche.js)
            'proprietaire'  => (int) $cremerie['owner_id'] === Auth::id(),
            'url'           => BASE . '/shops/' . $cremerie['id'],
        ];
    }
}
