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
}
