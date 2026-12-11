<?php

namespace App\Models;

/**
 * Modèle de la table orders.
 * Le total d'une commande n'est pas enregistré : il est calculé
 * à partir des articles (quantité × prix payé).
 */
class Order extends CRUD
{
    protected $table = 'orders';
    protected $primaryKey = 'id';
    protected $fillable = ['user_id', 'status_id', 'order_number', 'created_at'];

    /**
     * Commandes d'un client, de la plus récente à la plus ancienne, avec leur statut et leur total.
     */
    public function selectParClient(int $userId): array
    {
        $stmt = $this->prepare('SELECT o.id, o.order_number, o.created_at, st.name AS status,
                SUM(oi.quantity * oi.unit_price) AS total
            FROM orders o
            JOIN order_statuses st ON st.id = o.status_id
            JOIN order_items oi ON oi.order_id = o.id
            WHERE o.user_id = :user_id
            GROUP BY o.id, o.order_number, o.created_at, st.name
            ORDER BY o.created_at DESC');
        $stmt->bindValue(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Une commande du client (avec statut et total), ou false.
     * Le user_id dans la requête empêche un client d'ouvrir la commande d'un autre.
     */
    public function selectPourClient(int $orderId, int $userId)
    {
        $stmt = $this->prepare('SELECT o.id, o.order_number, o.created_at, st.name AS status,
                SUM(oi.quantity * oi.unit_price) AS total
            FROM orders o
            JOIN order_statuses st ON st.id = o.status_id
            JOIN order_items oi ON oi.order_id = o.id
            WHERE o.id = :id AND o.user_id = :user_id
            GROUP BY o.id, o.order_number, o.created_at, st.name');
        $stmt->bindValue(':id', $orderId);
        $stmt->bindValue(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetch();
    }
}
