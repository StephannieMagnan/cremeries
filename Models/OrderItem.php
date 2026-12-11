<?php

namespace App\Models;

/**
 * Modèle de la table order_items.
 * Clé primaire composée (order_id, product_id) : un produit apparaît une seule fois par commande.
 */
class OrderItem extends CRUD
{
    protected $table = 'order_items';
    protected $primaryKey = 'order_id';
    protected $fillable = ['order_id', 'product_id', 'quantity', 'unit_price'];

    /**
     * Articles d'une commande avec le produit, la crèmerie et le sous-total calculé.
     */
    public function selectParCommande(int $orderId): array
    {
        $stmt = $this->prepare('SELECT oi.quantity, oi.unit_price,
                oi.quantity * oi.unit_price AS subtotal,
                pr.name AS product, s.id AS shop_id, s.name AS shop
            FROM order_items oi
            JOIN products pr ON pr.id = oi.product_id
            JOIN shops s ON s.id = pr.shop_id
            WHERE oi.order_id = :order_id
            ORDER BY pr.name');
        $stmt->bindValue(':order_id', $orderId);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
