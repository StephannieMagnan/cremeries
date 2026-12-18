<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Province;
use App\Models\Shop;
use App\Providers\View;

/**
 * Page d'accueil : liste des crèmeries avec recherche, filtres, tri et pagination.
 *
 * Sans JavaScript, le formulaire de recherche est envoyé en GET et la page est recalculée ici.
 * Avec JavaScript, recherche.js interroge l'API /api/stores et remplace seulement les résultats.
 * Les deux utilisent les mêmes critères (Controller::filtresRecherche) et la même requête (Shop::rechercher).
 */
class AccueilController extends Controller
{
    /** Nombre de crèmeries par page (aussi utilisé par l'API). */
    public const PAR_PAGE = 9;

    /**
     * GET / : page d'accueil.
     */
    public function index(): void
    {
        // Un critère invalide dans l'adresse est simplement ignoré
        $filtres = $this->filtresRecherche($_GET)['filtres'];

        $page = $this->pageDemandee();
        $shop = new Shop();
        $resultat = $shop->rechercher($filtres, $page, self::PAR_PAGE);

        $nombrePages = max(1, (int) ceil($resultat['total'] / self::PAR_PAGE));

        // Une page trop loin affiche la dernière page
        if ($page > $nombrePages) {
            $page = $nombrePages;
            $resultat = $shop->rechercher($filtres, $page, self::PAR_PAGE);
        }

        $province = new Province();
        $city = new City();

        View::render('accueil', [
            'menu'         => 'accueil',
            'shops'        => $resultat['shops'],
            'total'        => $resultat['total'],
            'filtres'      => $filtres,
            'provinces'    => $province->select('name'),
            'villes'       => $filtres['province_id'] ? $city->selectParProvince($filtres['province_id']) : [],
            'favoris'      => $this->favorisUtilisateur(),
            'page'         => $page,
            'nombre_pages' => $nombrePages,
            // Critères gardés dans les liens de pagination (le tri par nom est la valeur par défaut)
            'parametres'   => self::parametresAdresse($filtres),
        ]);
    }

    /**
     * Critères actifs, tels qu'ils apparaissent dans l'adresse.
     */
    public static function parametresAdresse(array $filtres): array
    {
        $parametres = array_filter($filtres, fn ($valeur) => $valeur !== null && $valeur !== '');

        if (($parametres['sort'] ?? '') === 'name') {
            unset($parametres['sort']);
        }

        return $parametres;
    }
}
