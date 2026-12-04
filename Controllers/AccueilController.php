<?php

namespace App\Controllers;

use App\Providers\View;

/**
 * Page d'accueil.
 * La liste des crèmeries.
 */
class AccueilController extends Controller
{
    /**
     * GET / : page d'accueil.
     */
    public function index(): void
    {
        View::render('a-venir', [
            'menu'  => 'accueil',
            'titre' => 'Les crèmeries',
        ]);
    }
}
