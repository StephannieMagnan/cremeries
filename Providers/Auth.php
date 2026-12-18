<?php

namespace App\Providers;

/**
 * Authentification : utilisateur connecté et vérification des rôles.
 *
 * Seules les informations utiles à l'affichage sont gardées en session
 */
class Auth
{
    public const ROLE_CLIENT = 'client';
    public const ROLE_ADMIN = 'admin';
    /** Super administrateur : gère les comptes des clients et des administrateurs. */
    public const ROLE_SUPERADMIN = 'superadmin';

    /**
     * Ouvre la session de l'utilisateur après une connexion réussie.
     * L'identifiant de session est régénéré pour empêcher la fixation de session.
     */
    public static function connecter(array $utilisateur): void
    {
        session_regenerate_id(true);

        $_SESSION['utilisateur'] = [
            'id'         => (int) $utilisateur['id'],
            'first_name' => $utilisateur['first_name'],
            'last_name'  => $utilisateur['last_name'],
            'role'       => $utilisateur['role'],
        ];
    }

    /**
     * Ferme la session : données effacées, témoin supprimé, nouvel identifiant.
     */
    public static function deconnecter(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $parametres = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $parametres['path'], $parametres['domain'], $parametres['secure'], $parametres['httponly']);
        }

        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    /**
     * Utilisateur connecté, ou null.
     */
    public static function utilisateur(): ?array
    {
        return $_SESSION['utilisateur'] ?? null;
    }

    public static function estConnecte(): bool
    {
        return self::utilisateur() !== null;
    }

    public static function id(): ?int
    {
        return self::utilisateur()['id'] ?? null;
    }

    public static function aLeRole(string $role): bool
    {
        return (self::utilisateur()['role'] ?? null) === $role;
    }

    /**
     * Arrête le traitement si personne n'est connecté.
     * L'adresse demandée est gardée pour y revenir après la connexion.
     */
    public static function exigerConnexion(): void
    {
        if (!self::estConnecte()) {
            $_SESSION['retour_apres_connexion'] = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            Session::ajouterMessage('erreur', 'Connectez-vous pour accéder à cette page.');
            View::redirect('/login');
        }
    }

    /**
     * Arrête le traitement si l'utilisateur n'a pas le rôle demandé.
     */
    public static function exigerRole(string $role): void
    {
        self::exigerConnexion();

        if (!self::aLeRole($role)) {
            http_response_code(403);
            View::render('erreur', [
                'titre'   => 'Accès refusé',
                'message' => 'Votre compte ne permet pas d\'accéder à cette page.',
            ]);
            exit;
        }
    }

    /**
     * Retourne l'adresse demandée avant la connexion.
     */
    public static function adresseDeRetour(string $parDefaut): string
    {
        $adresse = $_SESSION['retour_apres_connexion'] ?? $parDefaut;
        unset($_SESSION['retour_apres_connexion']);

        if (BASE !== '' && str_starts_with($adresse, BASE)) {
            $adresse = substr($adresse, strlen(BASE));
        }

        // Seulement une adresse interne du site
        return str_starts_with($adresse, '/') && !str_starts_with($adresse, '//') ? $adresse : $parDefaut;
    }
}
