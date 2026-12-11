<?php

namespace App\Controllers;

use App\Models\Province;
use App\Models\Shop;
use App\Providers\View;

/**
 * Page d'accueil : liste des crèmeries avec recherche par nom et par province.
 */
class AccueilController extends Controller
{
    /** Nombre de crèmeries par page. */
    private const PAR_PAGE = 9;

    /**
     * GET / : page d'accueil.
     */
    public function index(): void
    {
        $filtres = [
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'province_id' => filter_var($_GET['province_id'] ?? '', FILTER_VALIDATE_INT) ?: null,
        ];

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

        View::render('accueil', [
            'menu'         => 'accueil',
            'shops'        => $resultat['shops'],
            'total'        => $resultat['total'],
            'filtres'      => $filtres,
            'provinces'    => $province->select('name'),
            'page'         => $page,
            'nombre_pages' => $nombrePages,
            // Paramètres gardés dans les liens de pagination
            'parametres'   => array_filter($filtres),
        ]);
    }
}
