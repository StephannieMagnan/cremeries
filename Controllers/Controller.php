<?php

namespace App\Controllers;

use App\Models\City;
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

    /**
     * Affiche la page d'erreur avec le code HTTP indiqué et arrête le traitement.
     * 403 : accès refusé, 404 : page introuvable.
     */
    protected function arreterAvecErreur(int $code, string $titre, string $message): never
    {
        http_response_code($code);
        View::render('erreur', [
            'titre'   => $titre,
            'message' => $message,
        ]);
        exit;
    }

    /**
     * Numéro de page demandé dans l'adresse.
     */
    protected function pageDemandee(): int
    {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

        return $page !== false && $page > 0 ? $page : 1;
    }

    /**
     * j6j6j6 devient J6J 6J6.
     */
    protected function normaliserCodePostal(string $code): ?string
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code));

        return $code === '' ? null : substr($code, 0, 3) . ' ' . substr($code, 3);
    }

    /**
     * Vrai si la ville existe et appartient à la province choisie.
     */
    protected function villeDansProvince(int $villeId, int $provinceId): bool
    {
        $ville = (new City())->selectId($villeId);

        return $ville !== false && (int) $ville['province_id'] === $provinceId;
    }
}
