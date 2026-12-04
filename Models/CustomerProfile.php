<?php

namespace App\Models;

/**
 * Modèle de la table customer_profiles.
 * Relation un-à-un avec users : un profil par compte (user_id unique).
 */
class CustomerProfile extends CRUD
{
    protected $table = 'customer_profiles';
    protected $primaryKey = 'id';
    protected $fillable = ['user_id', 'city_id', 'phone', 'address', 'postal_code', 'birth_date'];

    /**
     * Profil d'un utilisateur, ou false.
     */
    public function selectParUtilisateur(int $userId)
    {
        $stmt = $this->prepare('SELECT * FROM customer_profiles WHERE user_id = :user_id');
        $stmt->bindValue(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Modifie le profil de l'utilisateur, ou le crée s'il n'existe pas encore.
     */
    public function enregistrerPourUtilisateur(int $userId, array $donnees): void
    {
        $profil = $this->selectParUtilisateur($userId);

        if ($profil) {
            $this->update($donnees, $profil['id']);
        } else {
            $this->insert($donnees + ['user_id' => $userId]);
        }
    }
}
