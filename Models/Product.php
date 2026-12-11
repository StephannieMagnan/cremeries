<?php

namespace App\Models;

/**
 * Modèle de la table products.
 * Une crèmerie offre plusieurs produits (shop_id).
 */
class Product extends CRUD
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $fillable = ['shop_id', 'name', 'price'];

    /**
     * Produits d'une crèmerie, triés par nom.
     * commandes : nombre de commandes qui contiennent le produit.
     */
    public function selectParCremerie(int $shopId): array
    {
        $stmt = $this->prepare('SELECT pr.*,
                (SELECT COUNT(*) FROM order_items WHERE product_id = pr.id) AS commandes
            FROM products pr
            WHERE pr.shop_id = :shop_id
            ORDER BY pr.name');
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Vrai si le produit fait partie d'au moins une commande.
     * Un produit commandé ne peut pas être supprimé (historique des clients).
     */
    public function estCommande(int $productId): bool
    {
        $stmt = $this->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :product_id');
        $stmt->bindValue(':product_id', $productId);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }
}
