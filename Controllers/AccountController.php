<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Province;
use App\Models\User;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\Validator;
use App\Providers\View;

/**
 * Gestion client : profil et commandes.
 * Un client ne voit et ne modifie que son propre profil, et ne voit que ses propres commandes.
 */
class AccountController extends Controller
{
    /**
     * GET /account : profil de l'utilisateur connecté.
     */
    public function show(): void
    {
        Auth::exigerConnexion();

        $user = new User();

        View::render('account/show', [
            'menu'   => 'account',
            'onglet' => 'profil',
            'client' => $user->selectAvecProfil(Auth::id()),
        ]);
    }

    /**
     * GET /account/edit : formulaire de modification du profil.
     */
    public function edit(): void
    {
        Auth::exigerConnexion();

        $user = new User();
        $this->afficherFormulaire($user->selectAvecProfil(Auth::id()));
    }

    /**
     * POST /account/edit : valide puis enregistre le compte et le profil.
     */
    public function update(): void
    {
        Auth::exigerConnexion();
        $this->verifierJeton('/account/edit');

        $donnees = $this->donneesFormulaire();
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            $user = new User();
            $this->afficherFormulaire($donnees + ['email' => $user->selectAvecProfil(Auth::id())['email']], $erreurs);
            return;
        }

        $id = Auth::id();

        $user = new User();
        $user->update([
            'first_name' => $donnees['first_name'],
            'last_name'  => $donnees['last_name'],
        ], $id);

        $profil = new CustomerProfile();
        $profil->enregistrerPourUtilisateur($id, [
            'city_id'     => $donnees['city_id'] ?? null,
            'phone'       => $donnees['phone'] ?? null,
            'address'     => $donnees['address'] ?? null,
            'postal_code' => $this->normaliserCodePostal($donnees['postal_code'] ?? ''),
            'birth_date'  => $donnees['birth_date'] ?? null,
        ]);

        // Le nom affiché dans suit la modification
        $_SESSION['utilisateur']['first_name'] = trim($donnees['first_name']);
        $_SESSION['utilisateur']['last_name'] = trim($donnees['last_name']);

        Session::ajouterMessage('succes', 'Votre profil a été mis à jour.');
        View::redirect('/account');
    }

    /**
     * GET /account/orders : commandes du client connecté (date, numéro, statut, total).
     */
    public function orders(): void
    {
        Auth::exigerConnexion();

        $order = new Order();

        View::render('account/orders', [
            'menu'      => 'account',
            'onglet'    => 'orders',
            'commandes' => $order->selectParClient(Auth::id()),
        ]);
    }

    /**
     * GET /account/orders/{id} : détail d'une commande (produits, quantités, prix, sous-totaux).
     * La commande est cherchée avec l'identifiant du client connecté.
     */
    public function order(int $id): void
    {
        Auth::exigerConnexion();

        $order = new Order();
        $commande = $order->selectPourClient($id, Auth::id());

        if (!$commande) {
            $this->arreterAvecErreur(404, 'Commande introuvable', 'Cette commande n\'existe pas ou ne fait pas partie de vos commandes.');
        }

        $orderItem = new OrderItem();

        View::render('account/order', [
            'menu'     => 'account',
            'onglet'   => 'orders',
            'commande' => $commande,
            'articles' => $orderItem->selectParCommande($id),
        ]);
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    private function valider(array $donnees): array
    {
        $validateur = new Validator($donnees);

        $validateur->champ('first_name', 'Le prénom')->requis()->max(50);
        $validateur->champ('last_name', 'Le nom')->requis()->max(50);
        $validateur->champ('phone', 'Le téléphone')->requis()->telephone();
        $validateur->champ('address', 'L\'adresse')->max(255);
        $validateur->champ('postal_code', 'Le code postal')->codePostal();
        $validateur->champ('birth_date', 'La date de naissance')->requis()->datePassee();
        $validateur->champ('province_id', 'La province')->entier()
            ->regle(fn ($id) => (new Province())->selectId($id) !== false, 'Choisissez une province de la liste.');
        $validateur->champ('city_id', 'La ville')->entier()
            ->regle(fn ($id) => $this->villeDansProvince((int) $id, (int) ($donnees['province_id'] ?? 0)), 'Choisissez une ville de la province sélectionnée.');

        return $validateur->erreurs();
    }

    private function afficherFormulaire(array $client, array $erreurs = []): void
    {
        $province = new Province();
        $city = new City();
        $provinceId = (int) ($client['province_id'] ?? 0);

        View::render('account/edit', [
            'menu'       => 'account',
            'onglet'     => 'edit',
            'client'     => $client,
            'erreurs'    => $erreurs,
            'provinces'  => $province->select('name'),
            'villes'     => $provinceId > 0 ? $city->selectParProvince($provinceId) : [],
            'aujourdhui' => date('Y-m-d'),
        ]);
    }
}
