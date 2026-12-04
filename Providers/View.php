<?php

namespace App\Providers;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Affichage des vues avec Twig, réponses JSON et redirections.
 */
class View
{
    /** Instance de Twig. */
    private static ?Environment $twig = null;

    /**
     * Affiche une vue du dossier views.
     */
    public static function render(string $gabarit, array $donnees = []): void
    {
        echo self::twig()->render($gabarit . '.php.twig', $donnees);
    }

    /**
     * Envoie une réponse JSON avec le code HTTP indiqué.
     */
    public static function json(array $donnees, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Redirige vers une autre route du site et arrête le script.
     */
    public static function redirect(string $adresse): never
    {
        header('Location: ' . BASE . $adresse);
        exit;
    }

    /**
     * Configure Twig.
     */
    private static function twig(): Environment
    {
        if (self::$twig === null) {
            $chargeur = new FilesystemLoader(__DIR__ . '/../views');

            self::$twig = new Environment($chargeur, [
                'debug'      => MODE_DEBUG,
                'cache'      => false,
                'autoescape' => 'html',
            ]);

            // Variables accessibles dans toutes les vues
            self::$twig->addGlobal('base', BASE);
            self::$twig->addGlobal('nom_site', NOM_SITE);
            self::$twig->addGlobal('jeton_csrf', Session::jetonCsrf());
            self::$twig->addGlobal('annee', date('Y'));
            self::$twig->addGlobal('utilisateur', Auth::utilisateur());
        }

        // Les messages sont lus au dernier moment, puis retirés de la session
        self::$twig->addGlobal('messages', Session::lireMessages());

        return self::$twig;
    }
}
