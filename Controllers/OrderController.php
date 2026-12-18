<?php

namespace App\Controllers;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\View;

/**
 * Commande à partir du menu d'une crèmerie.
 *
 * Un client connecté choisit la quantité de chaque produit dans le menu de la fiche,
 * puis envoie la commande. Le paiement est simulé : la commande est enregistrée
 * avec le statut « payée » et apparaît dans Mes commandes.
 *
 * Le prix payé vient toujours de la base de données.
 */
class OrderController extends Controller
{
    /** Quantité maximale d'un produit dans une commande. */
    public const QUANTITE_MAX = 20;

    /**
     * POST /shops/{id}/orders : enregistre la commande, puis affiche son détail.
     */
    public function store(int $id): void
    {
        Auth::exigerConnexion();

        $menu = '/shops/' . $id . '#titre-menu';
        $this->verifierJeton($menu);

        if (!(new Shop())->selectId($id)) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        if (!Auth::aLeRole(Auth::ROLE_CLIENT)) {
            Session::ajouterMessage('erreur', 'Seul un compte client peut passer une commande.');
            View::redirect($menu);
        }

        $product = new Product();
        $produits = array_column($product->selectParCremerie($id), null, 'id');
        $articles = [];

        // quantites[id du produit] = quantité
        $quantites = is_array($_POST['quantites'] ?? null) ? $_POST['quantites'] : [];

        foreach ($quantites as $produitId => $quantite) {
            $quantite = is_string($quantite) ? trim($quantite) : '';

            if ($quantite === '' || $quantite === '0') {
                continue;
            }

            // Le produit doit appartenir à cette crèmerie et la quantité être un entier de 1 à 20
            if (!isset($produits[$produitId])
                || !ctype_digit($quantite)
                || (int) $quantite < 1
                || (int) $quantite > self::QUANTITE_MAX) {
                Session::ajouterMessage('erreur', 'La quantité de chaque produit doit être un nombre entier de 0 à ' . self::QUANTITE_MAX . '.');
                View::redirect($menu);
            }

            $articles[] = [
                'product_id' => (int) $produitId,
                'quantity'   => (int) $quantite,
                'unit_price' => $produits[$produitId]['price'],
            ];
        }

        if (empty($articles)) {
            Session::ajouterMessage('erreur', 'Choisissez au moins un produit à commander.');
            View::redirect($menu);
        }

        $status = new OrderStatus();
        $order = new Order();
        $commandeId = $order->creerCommande(Auth::id(), $status->idParNom(OrderStatus::PAYEE), $articles);

        Session::ajouterMessage('succes', 'Merci! Votre commande a été enregistrée (paiement simulé).');
        View::redirect('/account/orders/' . $commandeId);
    }
}
