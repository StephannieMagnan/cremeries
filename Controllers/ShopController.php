<?php

namespace App\Controllers;

use App\Providers\Auth;
use App\Providers\View;

/**
 * Crèmeries.
 */
class ShopController extends Controller
{
    /**
     * GET /shops/favorites : favoris du client connecté.
     */
    public function favorites(): void
    {
        Auth::exigerConnexion();

        View::render('a-venir', [
            'menu'  => 'favorites',
            'titre' => 'Mes favoris',
        ]);
    }

    /**
     * GET /shops/owned : crèmeries de l'administrateur connecté (rôle admin seulement).
     */
    public function owned(): void
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        View::render('a-venir', [
            'menu'  => 'owned',
            'titre' => 'Mes crèmeries',
        ]);
    }
}
