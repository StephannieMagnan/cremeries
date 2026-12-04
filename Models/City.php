<?php

namespace App\Models;

/**
 * Modèle de la table cities.
 * Chaque ville appartient à une seule province.
 */
class City extends CRUD
{
    protected $table = 'cities';
    protected $primaryKey = 'id';
    protected $fillable = ['province_id', 'name'];

    /**
     * Villes d'une province, triées par nom.
     */
    public function selectParProvince(int $provinceId): array
    {
        $stmt = $this->prepare('SELECT id, name FROM cities WHERE province_id = :province_id ORDER BY name');
        $stmt->bindValue(':province_id', $provinceId);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
