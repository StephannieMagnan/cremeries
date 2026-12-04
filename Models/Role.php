<?php

namespace App\Models;

/**
 * Modèle de la table roles (client, admin).
 */
class Role extends CRUD
{
    protected $table = 'roles';
    protected $primaryKey = 'id';
    protected $fillable = ['name'];

    /**
     * Identifiant d'un rôle à partir de son nom, ou null.
     */
    public function idParNom(string $nom): ?int
    {
        $stmt = $this->prepare('SELECT id FROM roles WHERE name = :name');
        $stmt->bindValue(':name', $nom);
        $stmt->execute();

        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
