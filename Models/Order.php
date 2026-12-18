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
     * Enregistre une commande et ses articles en une seule transaction.
     * Le numéro suit ceux de l'année.
     * Retourne l'id de la commande.
     */
    public function creerCommande(int $userId, int $statusId, array $articles): int
    {
        $annee = date('Y');
        $this->beginTransaction();

        try {
            // Dernier numéro de l'année (Deux commandes simultanées n'ont pas le même numéro)
            $stmt = $this->prepare('SELECT MAX(CAST(SUBSTRING(order_number, 10) AS UNSIGNED))
                FROM orders WHERE order_number LIKE :prefixe FOR UPDATE');
            $stmt->bindValue(':prefixe', 'CMD-' . $annee . '-%');
            $stmt->execute();
            $numero = sprintf('CMD-%s-%04d', $annee, (int) $stmt->fetchColumn() + 1);

            $id = (int) $this->insert([
                'user_id'      => $userId,
                'status_id'    => $statusId,
                'order_number' => $numero,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            $stmt = $this->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                VALUES (:order_id, :product_id, :quantity, :unit_price)');

            foreach ($articles as $article) {
                $stmt->bindValue(':order_id', $id);
                $stmt->bindValue(':product_id', $article['product_id']);
                $stmt->bindValue(':quantity', $article['quantity']);
                $stmt->bindValue(':unit_price', $article['unit_price']);
                $stmt->execute();
            }

            $this->commit();
        } catch (\Throwable $erreur) {
            $this->rollBack();
            throw $erreur;
        }

        return $id;
    }

    /**
     * Commandes d'un client, de la plus récente à la plus ancienne,
     * avec leur statut, leur total et le nom des crèmeries commandées.
     */
    public function selectParClient(int $userId): array
    {
        $stmt = $this->prepare('SELECT o.id, o.order_number, o.created_at, st.name AS status,
                SUM(oi.quantity * oi.unit_price) AS total,
                GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR \', \') AS shops
            FROM orders o
            JOIN order_statuses st ON st.id = o.status_id
            JOIN order_items oi ON oi.order_id = o.id
            JOIN products pr ON pr.id = oi.product_id
            JOIN shops s ON s.id = pr.shop_id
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
