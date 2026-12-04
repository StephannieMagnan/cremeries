<?php

namespace App\Models;

use Throwable;

/**
 * Modèle de la table users.
 * Un utilisateur a un rôle ; un client a un profil (customer_profiles).
 */
class User extends CRUD
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $fillable = ['role_id', 'first_name', 'last_name', 'email', 'password_hash'];

    /**
     * Utilisateur et nom de son rôle à partir du courriel, ou false.
     * Sert à la connexion.
     */
    public function selectParCourriel(string $courriel)
    {
        $sql = 'SELECT u.*, r.name AS role
                FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE u.email = :email';

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':email', mb_strtolower(trim($courriel)));
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Vrai si un compte utilise déjà ce courriel.
     */
    public function courrielExiste(string $courriel): bool
    {
        $stmt = $this->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->bindValue(':email', mb_strtolower(trim($courriel)));
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crée le compte et le profil du client:
     * si une des deux insertions échoue, rien n'est enregistré.
     * Retourne l'identifiant du nouvel utilisateur.
     */
    public function creerClient(array $compte, array $profil): int
    {
        $this->beginTransaction();

        try {
            $id = (int) $this->insert($compte);

            $sql = 'INSERT INTO customer_profiles (user_id, phone, birth_date)
                    VALUES (:user_id, :phone, :birth_date)';
            $stmt = $this->prepare($sql);
            $stmt->bindValue(':user_id', $id);
            $stmt->bindValue(':phone', $profil['phone']);
            $stmt->bindValue(':birth_date', $profil['birth_date']);
            $stmt->execute();

            $this->commit();

            return $id;
        } catch (Throwable $erreur) {
            $this->rollBack();
            throw $erreur;
        }
    }

    /**
     * Utilisateur avec son profil, sa ville et sa province, ou false.
     */
    public function selectAvecProfil(int $id)
    {
        $sql = 'SELECT u.id, u.first_name, u.last_name, u.email, u.created_at, r.name AS role,
                       p.phone, p.address, p.postal_code, p.birth_date, p.city_id,
                       c.name AS city, c.province_id, pr.name AS province, pr.code AS province_code
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN customer_profiles p ON p.user_id = u.id
                LEFT JOIN cities c ON c.id = p.city_id
                LEFT JOIN provinces pr ON pr.id = c.province_id
                WHERE u.id = :id';

        $stmt = $this->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }
}
