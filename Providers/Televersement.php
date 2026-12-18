<?php

namespace App\Providers;

/**
 * Téléchargement des photos des crèmeries (<input type="file">).
 *
 * Les fichiers sont enregistrés dans uploads/cremeries/ sous un nom aléatoire :
 * le nom choisi par l'utilisateur n'est jamais utilisé. Le type est vérifié à partir
 * du contenu du fichier (getimagesize).
 * La base de données garde le chemin relatif et en fait une adresse affichable.
 */
class Televersement
{
    /** Dossier des photos, à partir de la racine du projet. */
    public const DOSSIER = 'uploads/cremeries';

    /** Taille maximale d'une photo : 2 Mo. */
    public const TAILLE_MAX = 2 * 1024 * 1024;

    /** Types acceptés et extension enregistrée. */
    public const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Message d'erreur d'un fichier reçu, ou null s'il est valide.
     */
    public static function erreur(array $fichier): ?string
    {
        switch ($fichier['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'est trop lourde (2 Mo au plus).';
            case UPLOAD_ERR_PARTIAL:
                return 'n\'a été reçue qu\'en partie. Réessayez.';
            default:
                return 'n\'a pas pu être reçue. Réessayez.';
        }

        if ($fichier['size'] > self::TAILLE_MAX) {
            return 'est trop lourde (2 Mo au plus).';
        }

        if (!is_uploaded_file($fichier['tmp_name'])) {
            return 'n\'a pas pu être reçue. Réessayez.';
        }

        if (!isset(self::TYPES[self::typeReel($fichier['tmp_name'])])) {
            return 'doit être une image JPG, PNG ou WebP.';
        }

        return null;
    }

    /**
     * Déplace un fichier valide dans le dossier des photos et retourne son chemin relatif.
     */
    public static function enregistrer(array $fichier): string
    {
        $type = self::typeReel($fichier['tmp_name']);
        $chemin = self::DOSSIER . '/' . bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];

        if (!is_dir(self::cheminComplet(self::DOSSIER))) {
            mkdir(self::cheminComplet(self::DOSSIER), 0755, true);
        }

        if (!move_uploaded_file($fichier['tmp_name'], self::cheminComplet($chemin))) {
            throw new \RuntimeException('La photo n\'a pas pu être enregistrée dans ' . self::DOSSIER . '.');
        }

        return $chemin;
    }

    /**
     * Vrai si le chemin désigne une photo téléversée.
     */
    public static function estLocale(string $chemin): bool
    {
        return str_starts_with($chemin, self::DOSSIER . '/') && !str_contains($chemin, '..');
    }

    /**
     * Supprime une photo téléchargée.
     */
    public static function supprimer(string $chemin): void
    {
        if (self::estLocale($chemin) && is_file(self::cheminComplet($chemin))) {
            unlink(self::cheminComplet($chemin));
        }
    }

    /**
     * Type réel d'une image (ex. image/png), lu dans son contenu, ou null si ce n'est pas une image.
     */
    private static function typeReel(string $fichier): ?string
    {
        $infos = @getimagesize($fichier);

        return $infos === false ? null : $infos['mime'];
    }

    private static function cheminComplet(string $chemin): string
    {
        return dirname(__DIR__) . '/' . $chemin;
    }
}
