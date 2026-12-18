<?php

namespace App\Models;

/**
 * Modèle de la table shop_images.
 * Une crèmerie a de 1 à 3 images, classées par position.
 */
class ShopImage extends CRUD
{
    protected $table = 'shop_images';
    protected $primaryKey = 'id';
    protected $fillable = ['shop_id', 'image_url', 'position'];

    /**
     * Images d'une crèmerie, dans l'ordre d'affichage.
     */
    public function selectParCremerie(int $shopId): array
    {
        $stmt = $this->prepare('SELECT * FROM shop_images WHERE shop_id = :shop_id ORDER BY position');
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
