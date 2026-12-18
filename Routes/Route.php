<?php

namespace App\Routes;

use App\Providers\View;

/**
 * Routeur de l'application.
 *
 * Une route peut contenir un paramètre {id}.
 * La valeur trouvée dans l'adresse est transmise à l'action du contrôleur.
 */
class Route
{
    /** Routes enregistrées. */
    private static array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    /**
     * Enregistre une route qui répond à une requête GET.
     */
    public static function get(string $adresse, string $action): void
    {
        self::$routes['GET'][$adresse] = $action;
    }

    /**
     * Enregistre une route qui répond à une requête POST.
     */
    public static function post(string $adresse, string $action): void
    {
        self::$routes['POST'][$adresse] = $action;
    }

    /**
     * Trouve la route qui correspond à la requête et appelle l'action du contrôleur.
     */
    public static function dispatch(): void
    {
        $methode = $_SERVER['REQUEST_METHOD'];
        $adresse = self::adresseDemandee();

        foreach (self::$routes[$methode] ?? [] as $modele => $action) {
            $parametres = self::correspond($modele, $adresse);

            if ($parametres !== null) {
                [$nomControleur, $methodeControleur] = explode('@', $action);
                $classe = 'App\\Controllers\\' . $nomControleur;

                $controleur = new $classe();
                $controleur->$methodeControleur(...$parametres);
                return;
            }
        }

        // L'adresse existe.
        if (str_starts_with($adresse, '/api/') && self::existeAvecAutreMethode($methode, $adresse)) {
            header('Allow: ' . ($methode === 'GET' ? 'POST' : 'GET'));
            View::json(['erreur' => 'Cette adresse de l\'API n\'accepte pas la méthode ' . $methode . '.'], 405);
            return;
        }

        self::pageIntrouvable($adresse);
    }

    /**
     * Vrai si une route d'une autre méthode HTTP correspond à l'adresse.
     */
    private static function existeAvecAutreMethode(string $methode, string $adresse): bool
    {
        foreach (self::$routes as $autreMethode => $routes) {
            if ($autreMethode === $methode) {
                continue;
            }

            foreach (array_keys($routes) as $modele) {
                if (self::correspond($modele, $adresse) !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Compare une route à l'adresse demandée.
     * Retourne les paramètres trouvés, ou null si l'adresse ne correspond pas.
     */
    private static function correspond(string $modele, string $adresse): ?array
    {
        // {id} accepte seulement un nombre entier positif
        $expression = '#^' . preg_replace('#\{id\}#', '(\d+)', $modele) . '$#';

        if (!preg_match($expression, $adresse, $trouves)) {
            return null;
        }

        array_shift($trouves);

        return array_map('intval', $trouves);
    }

    /**
     * Retourne l'adresse demandée, sans le chemin de base du site.
     */
    private static function adresseDemandee(): string
    {
        $chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $chemin = rawurldecode($chemin);

        if (BASE !== '' && str_starts_with($chemin, BASE)) {
            $chemin = substr($chemin, strlen(BASE));
        }

        // /account/ et /account mènent à la même route
        $chemin = '/' . trim($chemin, '/');

        return $chemin === '/index.php' ? '/' : $chemin;
    }

    /**
     * Quand aucune route ne correspond.
     */
    private static function pageIntrouvable(string $adresse): void
    {
        if (str_starts_with($adresse, '/api/')) {
            View::json(['erreur' => 'Cette adresse de l\'API n\'existe pas.'], 404);
            return;
        }

        http_response_code(404);

        View::render('erreur', [
            'titre'   => 'Page introuvable',
            'message' => 'L\'adresse demandée ne correspond à aucune page du site.',
        ]);
    }
}
