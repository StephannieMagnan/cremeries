<?php

/**
 * Grâce au fichier .htaccess, toutes les requêtes passent par ce fichier,
 * qui charge la configuration, démarre la session, puis transmet
 * l'adresse demandée au routeur.
 */

use App\Providers\View;
use App\Routes\Route;

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Session sécurisée : témoin inaccessible (httponly).
 */
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

/**
 * Chemin de base du site). Sert à construire les adresses.
 */
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

/**
 * Toute exception non attrapée affiche la page d'erreur au lieu d'une page blanche.
 */
set_exception_handler(function (Throwable $exception): void {
    error_log($exception->getMessage());

    // Les appels à l'API reçoivent toujours du JSON, même en cas d'erreur
    if (str_contains($_SERVER['REQUEST_URI'], '/api/')) {
        View::json(['erreur' => 'Le serveur n\'a pas pu traiter la demande.'], 500);
        return;
    }

    http_response_code(500);

    View::render('erreur', [
        'titre'   => 'La page n\'a pas pu être chargée',
        'message' => 'Une erreur inattendue est survenue. Réessayez dans un instant.',
        'detail'  => MODE_DEBUG ? $exception->getMessage() : null,
    ]);
});

require_once __DIR__ . '/Routes/web.php';

Route::dispatch();
