<?php

namespace App\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Providers\Auth;
use App\Providers\MotDePasse;
use App\Providers\Session;
use App\Providers\Validator;
use App\Providers\View;

/**
 * Utilisateurs : création d'un compte client.
 */
class UserController extends Controller
{
    /**
     * GET /register : formulaire de création de compte.
     */
    public function create(): void
    {
        if (Auth::estConnecte()) {
            View::redirect('/account');
        }

        $this->afficherFormulaire([]);
    }

    /**
     * POST /register : valide, crée le compte et son profil, puis connecte le client.
     */
    public function store(): void
    {
        $this->verifierJeton('/register');

        $donnees = $this->donneesFormulaire();
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            // Les mots de passe ne sont jamais renvoyés dans le formulaire
            unset($donnees['password'], $donnees['password_confirm']);
            $this->afficherFormulaire($donnees, $erreurs);
            return;
        }

        $role = new Role();
        $user = new User();

        $id = $user->creerClient(
            [
                'role_id'       => $role->idParNom(Auth::ROLE_CLIENT),
                'first_name'    => $donnees['first_name'],
                'last_name'     => $donnees['last_name'],
                'email'         => mb_strtolower(trim($donnees['email'])),
                'password_hash' => password_hash($donnees['password'], PASSWORD_DEFAULT),
            ],
            [
                'phone'      => trim($donnees['phone']),
                'birth_date' => trim($donnees['birth_date']),
            ]
        );

        Auth::connecter([
            'id'         => $id,
            'first_name' => trim($donnees['first_name']),
            'last_name'  => trim($donnees['last_name']),
            'role'       => Auth::ROLE_CLIENT,
        ]);

        Session::ajouterMessage('succes', 'Bienvenue ' . trim($donnees['first_name']) . '! Votre compte a été créé.');
        View::redirect('/account');
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    /**
     * Règles de validation du formulaire de création de compte.
     */
    private function valider(array $donnees): array
    {
        $validateur = new Validator($donnees);

        $validateur->champ('first_name', 'Le prénom')->requis()->max(50);
        $validateur->champ('last_name', 'Le nom')->requis()->max(50);
        $validateur->champ('birth_date', 'La date de naissance')->requis()->datePassee();
        $validateur->champ('phone', 'Le téléphone')->requis()->telephone();
        $validateur->champ('email', 'Le courriel')->requis()->max(255)->courriel()
            ->regle(fn ($courriel) => !(new User())->courrielExiste($courriel), 'Un compte existe déjà avec ce courriel.');
        $validateur->champ('password', 'Le mot de passe')->requis()
            ->regle(fn ($motDePasse) => MotDePasse::estValide($motDePasse), 'Le mot de passe ne respecte pas tous les critères.');
        $validateur->champ('password_confirm', 'La confirmation')->requis('Confirmez le mot de passe.')
            ->identique('password', 'Les mots de passe ne correspondent pas.');

        return $validateur->erreurs();
    }

    private function afficherFormulaire(array $client, array $erreurs = []): void
    {
        View::render('user/create', [
            'menu'      => 'register',
            'client'    => $client,
            'erreurs'   => $erreurs,
            'criteres'   => MotDePasse::criteres(''),
            'aujourdhui' => date('Y-m-d'),
        ]);
    }
}
