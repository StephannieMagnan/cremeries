<?php

/**
 * Routeur du serveur de développement (php -S).
 * Le serveur intégré de PHP ne lit pas le fichier .htaccess : ce fichier le remplace.
 *
 * Démarrage : php -S localhost:8000 serveur.php
 */
if (is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require __DIR__ . '/index.php';
