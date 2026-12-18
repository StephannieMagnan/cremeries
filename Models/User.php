<?php

namespace App\Models;

use Throwable;

/**
 * Modèle de la table users.
 * Un utilisateur a un rôle ; un client a un profil.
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

    /**
     * Comptes pour la gestion des utilisateurs, triés par nom.
     *
     * $filtres : q (partie du nom ou du courriel), role (nom du rôle).
     * Chaque compte a son nombre de crèmeries et de commandes, et indique s'il a un profil client :
     * ces données décident si son rôle peut changer et s'il peut être supprimé.
     * Retourne ['users' => [...], 'total' => nombre de comptes].
     */
    public function rechercherComptes(array $filtres, int $page, int $parPage): array
    {
        $conditions = [];
        $valeurs = [];

        if (!empty($filtres['q'])) {
            $conditions[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE :q1 OR u.email LIKE :q2)";
            $valeurs[':q1'] = $valeurs[':q2'] = '%' . $filtres['q'] . '%';
        }

        if (!empty($filtres['role'])) {
            $conditions[] = 'r.name = :role';
            $valeurs[':role'] = $filtres['role'];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $stmt = $this->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id $where");
        $stmt->execute($valeurs);
        $total = (int) $stmt->fetchColumn();

        $stmt = $this->prepare("SELECT u.id, u.first_name, u.last_name, u.email, u.created_at, r.name AS role,
                (SELECT COUNT(*) FROM shops WHERE owner_id = u.id) AS shops_count,
                (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS orders_count,
                EXISTS (SELECT 1 FROM customer_profiles WHERE user_id = u.id) AS has_profile
            FROM users u
            JOIN roles r ON r.id = u.role_id
            $where
            ORDER BY u.last_name, u.first_name
            LIMIT :limite OFFSET :decalage");

        foreach ($valeurs as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limite', $parPage, \PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, \PDO::PARAM_INT);
        $stmt->execute();

        return ['users' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * Un compte avec les mêmes informations que rechercherComptes(), ou false.
     */
    public function selectCompte(int $id)
    {
        $stmt = $this->prepare('SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role,
                (SELECT COUNT(*) FROM shops WHERE owner_id = u.id) AS shops_count,
                (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS orders_count,
                EXISTS (SELECT 1 FROM customer_profiles WHERE user_id = u.id) AS has_profile
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id');
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }
}
