<?php

namespace App\Controllers;

use App\Models\User;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\View;

/**
 * Login : connexion et déconnexion.
 */
class AuthController extends Controller
{
    /**
     * GET /login : formulaire de connexion.
     */
    public function create(): void
    {
        if (Auth::estConnecte()) {
            View::redirect('/account');
        }

        // Page à afficher après la connexion.
        if (isset($_GET['retour'])) {
            $_SESSION['retour_apres_connexion'] = $this->adresseInterne($_GET['retour'], '/account');
        }

        View::render('auth/login', [
            'menu'    => 'login',
            'courriel' => '',
        ]);
    }

    /**
     * POST /login : vérifie le courriel et le mot de passe, puis ouvre la session.
     */
    public function store(): void
    {
        $this->verifierJeton('/login');

        $courriel = trim($_POST['email'] ?? '');
        $motDePasse = (string) ($_POST['password'] ?? '');

        $user = new User();
        $compte = $courriel !== '' ? $user->selectParCourriel($courriel) : false;

        if (!$compte || !password_verify($motDePasse, $compte['password_hash'])) {
            http_response_code(422);
            View::render('auth/login', [
                'menu'     => 'login',
                'courriel' => $courriel,
                'erreur'   => 'Courriel ou mot de passe incorrect.',
            ]);
            return;
        }

        if (password_needs_rehash($compte['password_hash'], PASSWORD_DEFAULT)) {
            $user->update(['password_hash' => password_hash($motDePasse, PASSWORD_DEFAULT)], $compte['id']);
        }

        Auth::connecter($compte);

        Session::ajouterMessage('succes', 'Bon retour, ' . $compte['first_name'] . '!');

        // Le super administrateur arrive directement à la gestion des comptes
        $parDefaut = $compte['role'] === Auth::ROLE_SUPERADMIN ? '/admin/users' : '/account';
        View::redirect(Auth::adresseDeRetour($parDefaut));
    }

    /**
     * POST /logout : ferme la session.
     */
    public function delete(): void
    {
        $this->verifierJeton('/');

        Auth::deconnecter();

        Session::ajouterMessage('succes', 'Vous êtes déconnecté. À bientôt!');
        View::redirect('/');
    }
}
