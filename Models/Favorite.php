<?php

namespace App\Models;

/**
 * Modèle de la table favorites.
 * Clé primaire composée (user_id, shop_id) : une crèmerie apparaît une seule fois dans les favoris d'un client.
 */
class Favorite extends CRUD
{
    protected $table = 'favorites';
    protected $primaryKey = 'user_id';
    protected $fillable = ['user_id', 'shop_id'];

    /**
     * Identifiants des crèmeries favorites d'un client.
     */
    public function idsParUtilisateur(int $userId): array
    {
        $stmt = $this->prepare('SELECT shop_id FROM favorites WHERE user_id = :user_id');
        $stmt->bindValue(':user_id', $userId);
        $stmt->execute();

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Vrai si la crèmerie fait partie des favoris du client.
     */
    public function estFavori(int $userId, int $shopId): bool
    {
        $stmt = $this->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = :user_id AND shop_id = :shop_id');
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Ajoute la crèmerie aux favoris.
     */
    public function ajouter(int $userId, int $shopId): void
    {
        $stmt = $this->prepare('INSERT IGNORE INTO favorites (user_id, shop_id) VALUES (:user_id, :shop_id)');
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
    }

    /**
     * Retire la crèmerie des favoris.
     */
    public function retirer(int $userId, int $shopId): void
    {
        $stmt = $this->prepare('DELETE FROM favorites WHERE user_id = :user_id AND shop_id = :shop_id');
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
    }
}
