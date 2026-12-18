<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\Validator;
use App\Providers\View;

/**
 * Produits d'une crèmerie : ajout, modification et suppression.
 * Seul le propriétaire de la crèmerie peut gérer ses produits.
 */
class ProductController extends Controller
{
    /**
     * GET /shops/{id}/products : liste des produits et formulaire d'ajout.
     */
    public function index(int $shopId): void
    {
        $cremerie = $this->exigerProprietaireCremerie($shopId);

        $this->afficherListe($cremerie);
    }

    /**
     * POST /shops/{id}/products : ajoute un produit à la crèmerie.
     */
    public function store(int $shopId): void
    {
        $cremerie = $this->exigerProprietaireCremerie($shopId);
        $this->verifierJeton('/shops/' . $shopId . '/products');

        $donnees = $this->donneesFormulaire();
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            $this->afficherListe($cremerie, $donnees, $erreurs);
            return;
        }

        $produit = new Product();
        $produit->insert($this->colonnes($donnees) + ['shop_id' => $shopId]);

        Session::ajouterMessage('succes', 'Le produit « ' . trim($donnees['name']) . ' » a été ajouté.');
        View::redirect('/shops/' . $shopId . '/products');
    }

    /**
     * GET /products/{id}/edit : formulaire de modification d'un produit.
     */
    public function edit(int $id): void
    {
        [$produit, $cremerie] = $this->exigerProprietaireProduit($id);

        $this->afficherFormulaire($produit, $cremerie);
    }

    /**
     * POST /products/{id}/edit : enregistre les modifications.
     */
    public function update(int $id): void
    {
        [$produit, $cremerie] = $this->exigerProprietaireProduit($id);
        $this->verifierJeton('/products/' . $id . '/edit');

        $donnees = $this->donneesFormulaire();
        $erreurs = $this->valider($donnees);

        if (!empty($erreurs)) {
            $this->afficherFormulaire($donnees + ['id' => $id], $cremerie, $erreurs);
            return;
        }

        (new Product())->update($this->colonnes($donnees), $id);

        Session::ajouterMessage('succes', 'Le produit « ' . trim($donnees['name']) . ' » a été modifié.');
        View::redirect('/shops/' . $cremerie['id'] . '/products');
    }

    /**
     * POST /products/{id}/delete : supprime un produit jamais commandé.
     */
    public function delete(int $id): void
    {
        [$produit, $cremerie] = $this->exigerProprietaireProduit($id);
        $retour = '/shops/' . $cremerie['id'] . '/products';
        $this->verifierJeton($retour);

        $modele = new Product();

        if ($modele->estCommande($id)) {
            // avertissement seulement quand on essaie : le produit fait partie de l'historique des clients
            Session::ajouterMessage('avertissement', 'Le produit « ' . $produit['name'] . ' » a déjà été commandé : il ne peut pas être supprimé, car il fait partie de l\'historique des clients.');
        } else {
            $modele->delete($id);
            Session::ajouterMessage('succes', 'Le produit « ' . $produit['name'] . ' » a été supprimé.');
        }

        View::redirect($retour);
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    /**
     * La crèmerie doit exister et appartenir à l'administrateur connecté.
     */
    private function exigerProprietaireCremerie(int $shopId): array
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        $cremerie = (new Shop())->selectId($shopId);

        if (!$cremerie) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        if ((int) $cremerie['owner_id'] !== Auth::id()) {
            $this->arreterAvecErreur(403, 'Accès refusé', 'Seul le propriétaire de cette crèmerie peut gérer ses produits.');
        }

        return $cremerie;
    }

    /**
     * Le produit doit exister et sa crèmerie appartenir à l'administrateur connecté.
     */
    private function exigerProprietaireProduit(int $id): array
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        $produit = (new Product())->selectId($id);

        if (!$produit) {
            $this->arreterAvecErreur(404, 'Produit introuvable', 'Ce produit n\'existe pas ou a été retiré.');
        }

        return [$produit, $this->exigerProprietaireCremerie((int) $produit['shop_id'])];
    }

    /**
     * Colonnes de la table products à enregistrer (le prix accepte la virgule).
     */
    private function colonnes(array $donnees): array
    {
        return [
            'name'  => $donnees['name'],
            'price' => round((float) str_replace(',', '.', (string) $donnees['price']), 2),
        ];
    }

    private function valider(array $donnees): array
    {
        $validateur = new Validator($donnees);

        $validateur->champ('name', 'Le nom du produit')->requis()->max(100);
        $validateur->champ('price', 'Le prix')->requis()->nombre()->entre(0, 9999.99)
            ->regle(fn ($prix) => preg_match('/^\d+([.,]\d{1,2})?$/', $prix) === 1, 'Le prix doit avoir au plus deux décimales, par exemple 4,75.');

        return $validateur->erreurs();
    }

    private function afficherListe(array $cremerie, array $produitSaisi = [], array $erreurs = []): void
    {
        $produit = new Product();

        View::render('products/index', [
            'menu'     => 'owned',
            'shop'     => $cremerie,
            'produits' => $produit->selectParCremerie((int) $cremerie['id']),
            'produit'  => $produitSaisi,
            'erreurs'  => $erreurs,
        ]);
    }

    private function afficherFormulaire(array $produit, array $cremerie, array $erreurs = []): void
    {
        View::render('products/edit', [
            'menu'    => 'owned',
            'shop'    => $cremerie,
            'produit' => $produit,
            'erreurs' => $erreurs,
        ]);
    }
}
