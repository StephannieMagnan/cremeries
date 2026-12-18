<?php

namespace App\Models;

/**
 * Modèle de la table order_statuses (payée, annulée).
 */
class OrderStatus extends CRUD
{
    protected $table = 'order_statuses';
    protected $primaryKey = 'id';
    protected $fillable = ['name'];

    /** Statut d'une commande passée sur le site (le paiement est simulé). */
    public const PAYEE = 'payée';

    /**
     * Id du statut portant ce nom, ou null.
     */
    public function idParNom(string $nom): ?int
    {
        $stmt = $this->prepare('SELECT id FROM order_statuses WHERE name = :name');
        $stmt->bindValue(':name', $nom);
        $stmt->execute();
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
