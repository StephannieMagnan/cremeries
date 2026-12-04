<?php

namespace App\Models;

/**
 * Modèle de la table provinces.
 * Une province contient plusieurs villes.
 */
class Province extends CRUD
{
    protected $table = 'provinces';
    protected $primaryKey = 'id';
    protected $fillable = ['name', 'code'];
}
