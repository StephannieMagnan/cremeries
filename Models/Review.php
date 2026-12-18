<?php

namespace App\Models;

use PDO;

/**
 * Modèle de la table reviews.
 * Un client donne au plus un avis par crèmerie.
 * Note de 1 à 5 et commentaire de 10 à 500 caractères.
 */
class Review extends CRUD
{
    protected $table = 'reviews';
    protected $primaryKey = 'id';
    protected $fillable = ['user_id', 'shop_id', 'rating', 'comment'];

    /** Longueurs permises pour le commentaire. */
    public const COMMENTAIRE_MIN = 10;
    public const COMMENTAIRE_MAX = 500;

    /** Colonnes affichées pour un avis : l'auteur est présenté par son prénom et l'initiale de son nom. */
    private const COLONNES = 'r.id, r.rating, r.comment, r.created_at,
        CONCAT(u.first_name, \' \', LEFT(u.last_name, 1), \'.\') AS author';

    /**
     * Avis d'une crèmerie, du plus récent au plus ancien, une page à la fois
     * (même pagination que Shop::rechercher : LIMIT et OFFSET).
     */
    public function selectParCremerie(int $shopId, int $page, int $parPage): array
    {
        $stmt = $this->prepare('SELECT ' . self::COLONNES . '
            FROM reviews r
            JOIN users u ON u.id = r.user_id
            WHERE r.shop_id = :shop_id
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT :limite OFFSET :decalage');
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Un avis avec son auteur, ou false.
     */
    public function selectAvecAuteur(int $id)
    {
        $stmt = $this->prepare('SELECT ' . self::COLONNES . '
            FROM reviews r
            JOIN users u ON u.id = r.user_id
            WHERE r.id = :id');
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Vrai si le client a déjà donné son avis sur la crèmerie.
     */
    public function aDejaDonne(int $userId, int $shopId): bool
    {
        $stmt = $this->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = :user_id AND shop_id = :shop_id');
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Note moyenne et nombre d'avis d'une crèmerie.
     */
    public function resume(int $shopId): array
    {
        $stmt = $this->prepare('SELECT ROUND(AVG(rating), 1) AS rating, COUNT(*) AS reviews_count
            FROM reviews WHERE shop_id = :shop_id');
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();
        $resume = $stmt->fetch();

        return [
            'rating'        => $resume['rating'] !== null ? (float) $resume['rating'] : null,
            'reviews_count' => (int) $resume['reviews_count'],
        ];
    }
}
