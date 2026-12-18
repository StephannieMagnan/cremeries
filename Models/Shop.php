<?php

namespace App\Models;

use PDO;
use Throwable;

/**
 * Modèle de la table shops.
 * Une crèmerie appartient à un administrateur (owner_id) et se trouve dans une ville.
 * Ses images sont dans shop_images et ses produits dans products.
 */
class Shop extends CRUD
{
    protected $table = 'shops';
    protected $primaryKey = 'id';
    protected $fillable = ['owner_id', 'city_id', 'name', 'description', 'address', 'postal_code', 'latitude', 'longitude'];

    /** Colonnes communes aux listes de crèmeries. */
    private const COLONNES_CARTE = '
        s.id, s.owner_id, s.name, s.description, s.address, s.postal_code,
        c.name AS city, p.code AS province_code,
        (SELECT image_url FROM shop_images WHERE shop_id = s.id ORDER BY position LIMIT 1) AS image_url,
        (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE shop_id = s.id) AS rating,
        (SELECT COUNT(*) FROM reviews WHERE shop_id = s.id) AS reviews_count';

    /* ------------------------------------------------------------
       Lecture
      ------------------------------------------------------------ */

    /** Tris acceptés par la recherche. */
    public const TRIS = ['name', 'name_desc', 'rating', 'proximity'];

    private const RAYON_TERRE_KM = 6371;

    /**
     * Recherche de l'accueil et de l'API /api/stores.
     *
     * $filtres (déjà validés par le contrôleur) :
     *   q          : partie du nom de la crèmerie
     *   province_id, city_id
     *   min_rating : note moyenne minimale (1 à 5)
     *   sort       : name (A à Z), name_desc (Z à A), rating (meilleure note) ou proximity
     *   latitude, longitude : position du visiteur, pour le tri par proximité
     *
     * Retourne ['shops' => [...], 'total' => nombre de résultats].
     * Avec le tri par proximité, chaque crèmerie reçoit sa distance.
     */
    public function rechercher(array $filtres, int $page, int $parPage): array
    {
        $conditions = [];
        $valeurs = [];

        if (!empty($filtres['q'])) {
            $conditions[] = 's.name LIKE :q';
            $valeurs[':q'] = '%' . $filtres['q'] . '%';
        }

        if (!empty($filtres['province_id'])) {
            $conditions[] = 'p.id = :province_id';
            $valeurs[':province_id'] = (int) $filtres['province_id'];
        }

        if (!empty($filtres['city_id'])) {
            $conditions[] = 'c.id = :city_id';
            $valeurs[':city_id'] = (int) $filtres['city_id'];
        }

        if (!empty($filtres['min_rating'])) {
            $conditions[] = '(SELECT AVG(rating) FROM reviews WHERE shop_id = s.id) >= :min_rating';
            $valeurs[':min_rating'] = (int) $filtres['min_rating'];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $jointures = 'FROM shops s
            JOIN cities c ON c.id = s.city_id
            JOIN provinces p ON p.id = c.province_id';

        // Nombre total de résultats
        $stmt = $this->prepare("SELECT COUNT(*) $jointures $where");
        $stmt->execute($valeurs);
        $total = (int) $stmt->fetchColumn();

        // Distance et ordre des résultats
        $colonnes = self::COLONNES_CARTE;
        $tri = $filtres['sort'] ?? 'name';

        if ($tri === 'proximity') {
            $colonnes .= ', ' . $this->formuleDistance() . ' AS distance_km';
            $valeurs[':lat1'] = $valeurs[':lat2'] = (float) $filtres['latitude'];
            $valeurs[':lng'] = (float) $filtres['longitude'];
        }

        $ordre = match ($tri) {
            'name_desc' => 's.name DESC',
            'rating'    => 'rating IS NULL, rating DESC, reviews_count DESC, s.name',
            // Les crèmeries sans coordonnées sont placées à la fin
            'proximity' => 'distance_km IS NULL, distance_km, s.name',
            default     => 's.name',
        };

        // Résultats de la page demandée
        $sql = "SELECT $colonnes $jointures $where ORDER BY $ordre LIMIT :limite OFFSET :decalage";
        $stmt = $this->prepare($sql);

        foreach ($valeurs as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['shops' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * Crèmeries favorites d'un client, de la plus récemment ajoutée à la plus ancienne.
     */
    public function selectFavoris(int $userId): array
    {
        $stmt = $this->prepare('SELECT ' . self::COLONNES_CARTE . '
            FROM favorites f
            JOIN shops s ON s.id = f.shop_id
            JOIN cities c ON c.id = s.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE f.user_id = :user_id
            ORDER BY f.created_at DESC, s.name');
        $stmt->bindValue(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Crèmeries d'un administrateur, triées par nom.
     */
    public function selectParProprietaire(int $userId): array
    {
        $stmt = $this->prepare('SELECT ' . self::COLONNES_CARTE . '
            FROM shops s
            JOIN cities c ON c.id = s.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE s.owner_id = :owner_id
            ORDER BY s.name');
        $stmt->bindValue(':owner_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fiche complète d'une crèmerie (ville, province, note), ou false.
     */
    public function selectDetail(int $id)
    {
        $stmt = $this->prepare('SELECT s.*, c.name AS city, c.province_id, p.name AS province, p.code AS province_code,
                (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE shop_id = s.id) AS rating,
                (SELECT COUNT(*) FROM reviews WHERE shop_id = s.id) AS reviews_count
            FROM shops s
            JOIN cities c ON c.id = s.city_id
            JOIN provinces p ON p.id = c.province_id
            WHERE s.id = :id');
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Vrai si la crèmerie existe et appartient à l'utilisateur.
     */
    public function appartientA(int $shopId, int $userId): bool
    {
        $shop = $this->selectId($shopId);

        return $shop !== false && (int) $shop['owner_id'] === $userId;
    }

    /* ------------------------------------------------------------
       Écriture (crèmerie + images dans une transaction)
      ------------------------------------------------------------ */

    /**
     * Ajoute une crèmerie avec ses images et retourne son identifiant.
     */
    public function creerAvecImages(array $donnees, array $images): int
    {
        $this->beginTransaction();

        try {
            $id = (int) $this->insert($donnees);
            $this->remplacerImages($id, $images);
            $this->commit();

            return $id;
        } catch (Throwable $erreur) {
            $this->rollBack();
            throw $erreur;
        }
    }

    /**
     * Modifie une crèmerie et remplace ses images.
     */
    public function modifierAvecImages(int $id, array $donnees, array $images): void
    {
        $this->beginTransaction();

        try {
            $this->update($donnees, $id);
            $this->remplacerImages($id, $images);
            $this->commit();
        } catch (Throwable $erreur) {
            $this->rollBack();
            throw $erreur;
        }
    }

    /**
     * Supprime une crèmerie, ses produits et ses images.
     * Refuse (retourne false) si un de ses produits fait partie d'une commande :
     * l'historique des commandes des clients doit rester complet.
     */
    public function supprimerSiPossible(int $id): bool
    {
        $stmt = $this->prepare('SELECT COUNT(*) FROM order_items oi
            JOIN products pr ON pr.id = oi.product_id
            WHERE pr.shop_id = :shop_id');
        $stmt->bindValue(':shop_id', $id);
        $stmt->execute();

        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }

        $this->beginTransaction();

        try {
            // Les images, avis et favoris sont supprimés en cascade par la base de données
            $stmt = $this->prepare('DELETE FROM products WHERE shop_id = :shop_id');
            $stmt->bindValue(':shop_id', $id);
            $stmt->execute();

            $this->delete($id);
            $this->commit();

            return true;
        } catch (Throwable $erreur) {
            $this->rollBack();
            throw $erreur;
        }
    }

    /**
     * Distance entre la crèmerie et la position.
     * Avec les vraies requêtes préparées, un même paramètre ne peut pas être utilisé deux fois :
     * la latitude est donc transmise deux fois.
     */
    private function formuleDistance(): string
    {
        return 'ROUND(' . self::RAYON_TERRE_KM . ' * 2 * ASIN(SQRT(
                POWER(SIN(RADIANS(s.latitude - :lat1) / 2), 2)
                + COS(RADIANS(:lat2)) * COS(RADIANS(s.latitude))
                * POWER(SIN(RADIANS(s.longitude - :lng) / 2), 2)
            )), 1)';
    }

    /**
     * Remplace toutes les images de la crèmerie.
     */
    private function remplacerImages(int $shopId, array $images): void
    {
        $stmt = $this->prepare('DELETE FROM shop_images WHERE shop_id = :shop_id');
        $stmt->bindValue(':shop_id', $shopId);
        $stmt->execute();

        $stmt = $this->prepare('INSERT INTO shop_images (shop_id, image_url, position) VALUES (:shop_id, :image_url, :position)');

        foreach (array_values($images) as $index => $url) {
            $stmt->bindValue(':shop_id', $shopId);
            $stmt->bindValue(':image_url', $url);
            $stmt->bindValue(':position', $index + 1);
            $stmt->execute();
        }
    }
}
