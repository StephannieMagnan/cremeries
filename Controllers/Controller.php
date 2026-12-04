<?php

namespace App\Controllers;

use App\Providers\Session;
use App\Providers\View;

/**
 * Classe parente des contrôleurs.
 */
abstract class Controller
{
    /**
     * Données du formulaire, sans le jeton CSRF.
     */
    protected function donneesFormulaire(): array
    {
        $donnees = $_POST;
        unset($donnees['jeton_csrf']);

        return $donnees;
    }

    /**
     * Données JSON envoyées par fetch(), ou les données POST d'un formulaire.
     */
    protected function donneesJson(): array
    {
        $donnees = json_decode(file_get_contents('php://input'), true);

        return is_array($donnees) ? $donnees : $_POST;
    }

    /**
     * Arrête le traitement si le formulaire ne provient pas du site.
     */
    protected function verifierJeton(string $retour): void
    {
        if (!Session::jetonCsrfValide()) {
            Session::ajouterMessage('erreur', 'Le formulaire a expiré. Envoyez-le de nouveau.');
            View::redirect($retour);
        }
    }
}
