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
 * Gestion des comptes, réservée au super administrateur.
 *
 * - Liste de tous les comptes, avec recherche et filtre par rôle;
 * - création d'un compte administrateur;
 * - changement de rôle (client - administrateur);
 * - suppression d'un compte.
 *
 * Règles qui protègent les données :
 * - le super administrateur ne peut ni changer son propre rôle ni supprimer son propre compte, ses comptes ne sont pas modifiables;
 * - un administrateur qui possède des crèmeries ne peut pas être supprimé;
 * - un client qui a des commandes ne peut pas être supprimé;
 * - un administrateur sans profil client (téléphone, date de naissance) ne peut pas devenir client.
 */
class AdminUserController extends Controller
{
    /** Nombre de comptes par page. */
    private const PAR_PAGE = 20;

    /** Rôles qu'un compte peut recevoir ici. */
    private const ROLES_MODIFIABLES = [Auth::ROLE_CLIENT, Auth::ROLE_ADMIN];

    /**
     * GET /admin/users : liste des comptes.
     */
    public function index(): void
    {
        Auth::exigerRole(Auth::ROLE_SUPERADMIN);

        // Critères de l'adresse : un rôle inconnu est ignoré
        $q = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
        $role = $_GET['role'] ?? '';
        $roles = [Auth::ROLE_CLIENT, Auth::ROLE_ADMIN, Auth::ROLE_SUPERADMIN];
        $filtres = [
            'q'    => mb_substr($q, 0, 100),
            'role' => in_array($role, $roles, true) ? $role : '',
        ];

        $page = $this->pageDemandee();
        $user = new User();
        $resultat = $user->rechercherComptes($filtres, $page, self::PAR_PAGE);
        $nombrePages = max(1, (int) ceil($resultat['total'] / self::PAR_PAGE));

        if ($page > $nombrePages) {
            $page = $nombrePages;
            $resultat = $user->rechercherComptes($filtres, $page, self::PAR_PAGE);
        }

        View::render('admin/users/index', [
            'menu'         => 'users',
            'comptes'      => $resultat['users'],
            'total'        => $resultat['total'],
            'filtres'      => $filtres,
            'page'         => $page,
            'nombre_pages' => $nombrePages,
            'parametres'   => array_filter($filtres),
        ]);
    }

    /**
     * GET /admin/users/create : formulaire de création d'un administrateur.
     */
    public function create(): void
    {
        Auth::exigerRole(Auth::ROLE_SUPERADMIN);

        $this->afficherFormulaire([]);
    }

    /**
     * POST /admin/users : crée le compte administrateur.
     */
    public function store(): void
    {
        Auth::exigerRole(Auth::ROLE_SUPERADMIN);
        $this->verifierJeton('/admin/users/create');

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

        $user->insert([
            'role_id'       => $role->idParNom(Auth::ROLE_ADMIN),
            'first_name'    => trim($donnees['first_name']),
            'last_name'     => trim($donnees['last_name']),
            'email'         => mb_strtolower(trim($donnees['email'])),
            'password_hash' => password_hash($donnees['password'], PASSWORD_DEFAULT),
        ]);

        Session::ajouterMessage('succes', 'Le compte administrateur « ' . trim($donnees['first_name']) . ' ' . trim($donnees['last_name']) . ' » a été créé.');
        View::redirect('/admin/users');
    }

    /**
     * POST /admin/users/{id}/role : passe le compte au rôle client ou administrateur.
     */
    public function updateRole(int $id): void
    {
        Auth::exigerRole(Auth::ROLE_SUPERADMIN);

        $retour = $this->adresseInterne($_POST['retour'] ?? null, '/admin/users');
        $this->verifierJeton($retour);

        $compte = $this->compteModifiable($id, $retour);
        $nouveauRole = $_POST['role'] ?? '';

        if (!in_array($nouveauRole, self::ROLES_MODIFIABLES, true)) {
            Session::ajouterMessage('erreur', 'Ce rôle n\'existe pas.');
            View::redirect($retour);
        }

        $nom = $compte['first_name'] . ' ' . $compte['last_name'];

        if ($nouveauRole === $compte['role']) {
            Session::ajouterMessage('avertissement', $nom . ' a déjà ce rôle.');
            View::redirect($retour);
        }

        if ($nouveauRole === Auth::ROLE_CLIENT) {
            if ((int) $compte['shops_count'] > 0) {
                Session::ajouterMessage('avertissement', $nom . ' possède des crèmeries : ce compte doit rester administrateur.');
                View::redirect($retour);
            }

            if (!$compte['has_profile']) {
                Session::ajouterMessage('avertissement', $nom . ' n\'a pas de profil client (téléphone et date de naissance) : ce compte ne peut pas devenir client.');
                View::redirect($retour);
            }
        }

        $role = new Role();
        $user = new User();
        $user->update(['role_id' => $role->idParNom($nouveauRole)], $id);

        $libelle = $nouveauRole === Auth::ROLE_ADMIN ? 'administrateur' : 'client';
        Session::ajouterMessage('succes', $nom . ' est maintenant ' . $libelle . '.');
        View::redirect($retour);
    }

    /**
     * POST /admin/users/{id}/delete : supprime le compte.
     * Le profil client, les favoris et les avis du compte sont supprimés avec lui.
     */
    public function delete(int $id): void
    {
        Auth::exigerRole(Auth::ROLE_SUPERADMIN);

        $retour = $this->adresseInterne($_POST['retour'] ?? null, '/admin/users');
        $this->verifierJeton($retour);

        $compte = $this->compteModifiable($id, $retour);
        $nom = $compte['first_name'] . ' ' . $compte['last_name'];

        if ((int) $compte['shops_count'] > 0) {
            Session::ajouterMessage('avertissement', 'Le compte « ' . $nom . ' » ne peut pas être supprimé : il possède des crèmeries.');
            View::redirect($retour);
        }

        if ((int) $compte['orders_count'] > 0) {
            Session::ajouterMessage('avertissement', 'Le compte « ' . $nom . ' » ne peut pas être supprimé : ses commandes font partie de l\'historique.');
            View::redirect($retour);
        }

        $user = new User();
        $user->delete($id);

        Session::ajouterMessage('succes', 'Le compte « ' . $nom . ' » a été supprimé.');
        View::redirect($retour);
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    /**
     * Compte à modifier refusé si c'est le compte connecté ou un super administrateur.
     */
    private function compteModifiable(int $id, string $retour): array
    {
        $user = new User();
        $compte = $user->selectCompte($id);

        if (!$compte) {
            $this->arreterAvecErreur(404, 'Compte introuvable', 'Ce compte n\'existe pas ou a été supprimé.');
        }

        if ($id === Auth::id() || $compte['role'] === Auth::ROLE_SUPERADMIN) {
            Session::ajouterMessage('erreur', 'Un compte super administrateur ne peut pas être modifié ici.');
            View::redirect($retour);
        }

        return $compte;
    }

    /**
     * Règles du formulaire de création d'un administrateur (mêmes règles que l'inscription d'un client).
     */
    private function valider(array $donnees): array
    {
        $validateur = new Validator($donnees);

        $validateur->champ('first_name', 'Le prénom')->requis()->max(50);
        $validateur->champ('last_name', 'Le nom')->requis()->max(50);
        $validateur->champ('email', 'Le courriel')->requis()->max(255)->courriel()
            ->regle(fn ($courriel) => !(new User())->courrielExiste($courriel), 'Un compte existe déjà avec ce courriel.');
        $validateur->champ('password', 'Le mot de passe')->requis()
            ->regle(fn ($motDePasse) => MotDePasse::estValide($motDePasse), 'Le mot de passe ne respecte pas tous les critères.');
        $validateur->champ('password_confirm', 'La confirmation')->requis('Confirmez le mot de passe.')
            ->identique('password', 'Les mots de passe ne correspondent pas.');

        return $validateur->erreurs();
    }

    private function afficherFormulaire(array $compte, array $erreurs = []): void
    {
        View::render('admin/users/create', [
            'menu'     => 'users',
            'compte'   => $compte,
            'erreurs'  => $erreurs,
            'criteres' => MotDePasse::criteres(''),
        ]);
    }
}
