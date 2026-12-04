<?php

namespace App\Providers;

/**
 * Règles du mot de passe, définies à un seul endroit.
 * Utilisées par l'API de validation et par la validation finale à la création du compte.
 */
class MotDePasse
{
    public const LONGUEUR_MIN = 8;
    public const LONGUEUR_MAX = 72; // limite de l'algorithme bcrypt utilisé par password_hash()

    /**
     * Retourne chaque critère avec son libellé et s'il est rempli.
     */
    public static function criteres(string $motDePasse): array
    {
        return [
            [
                'cle'     => 'longueur',
                'libelle' => 'Au moins ' . self::LONGUEUR_MIN . ' caractères',
                'rempli'  => mb_strlen($motDePasse) >= self::LONGUEUR_MIN,
            ],
            [
                'cle'     => 'majuscule',
                'libelle' => 'Une lettre majuscule',
                'rempli'  => preg_match('/\p{Lu}/u', $motDePasse) === 1,
            ],
            [
                'cle'     => 'minuscule',
                'libelle' => 'Une lettre minuscule',
                'rempli'  => preg_match('/\p{Ll}/u', $motDePasse) === 1,
            ],
            [
                'cle'     => 'chiffre',
                'libelle' => 'Un chiffre',
                'rempli'  => preg_match('/\d/', $motDePasse) === 1,
            ],
            [
                'cle'     => 'special',
                'libelle' => 'Un caractère spécial (ex. : ! ? # $)',
                'rempli'  => preg_match('/[^\p{L}\d]/u', $motDePasse) === 1,
            ],
        ];
    }

    /**
     * Vrai si tous les critères sont remplis et que la longueur maximale est respectée.
     */
    public static function estValide(string $motDePasse): bool
    {
        if (strlen($motDePasse) > self::LONGUEUR_MAX) {
            return false;
        }

        foreach (self::criteres($motDePasse) as $critere) {
            if (!$critere['rempli']) {
                return false;
            }
        }

        return true;
    }
}
