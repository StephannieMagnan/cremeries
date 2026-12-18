<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Favorite;
use App\Models\Province;
use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\View;

/**
 * Classe parente des contrôleurs.
 */
abstract class Controller
{
    /**
     * Données du formulaire, sans le jeton CSRF.
     */
    protected function donneesFormulaire(): array
    {
        $donnees = $_POST;
        unset($donnees['jeton_csrf']);

        return $donnees;
    }

    /**
     * Données JSON envoyées par fetch(), ou les données POST d'un formulaire.
     */
    protected function donneesJson(): array
    {
        $donnees = json_decode(file_get_contents('php://input'), true);

        return is_array($donnees) ? $donnees : $_POST;
    }

    /**
     * Arrête le traitement si le formulaire ne provient pas du site.
     */
    protected function verifierJeton(string $retour): void
    {
        if (!Session::jetonCsrfValide()) {
            Session::ajouterMessage('erreur', 'Le formulaire a expiré. Envoyez-le de nouveau.');
            View::redirect($retour);
        }
    }

    /**
     * Affiche la page d'erreur avec le code HTTP indiqué et arrête le traitement.
     * 403 : accès refusé, 404 : page introuvable.
     */
    protected function arreterAvecErreur(int $code, string $titre, string $message): never
    {
        http_response_code($code);
        View::render('erreur', [
            'titre'   => $titre,
            'message' => $message,
        ]);
        exit;
    }

    /**
     * Numéro de page demandé dans l'adresse.
     */
    protected function pageDemandee(): int
    {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

        return $page !== false && $page > 0 ? $page : 1;
    }

    /**
     * j6j6j6 devient J6J 6J6.
     */
    protected function normaliserCodePostal(string $code): ?string
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code));

        return $code === '' ? null : substr($code, 0, 3) . ' ' . substr($code, 3);
    }

    /**
     * Vrai si la ville existe et appartient à la province choisie.
     */
    protected function villeDansProvince(int $villeId, int $provinceId): bool
    {
        $ville = (new City())->selectId($villeId);

        return $ville !== false && (int) $ville['province_id'] === $provinceId;
    }

    /**
     * Identifiants des crèmeries favorites de l'utilisateur connecté.
     * Sert à afficher l'état du cœur sur les cartes.
     */
    protected function favorisUtilisateur(): array
    {
        return Auth::estConnecte() ? (new Favorite())->idsParUtilisateur(Auth::id()) : [];
    }

    /**
     * Adresse interne du site reçue d'un formulaire.
     * Refuse les adresses externes (//site.com, https://…) pour éviter les redirections ouvertes.
     */
    protected function adresseInterne(?string $adresse, string $parDefaut): string
    {
        $adresse = (string) $adresse;

        return str_starts_with($adresse, '/') && !str_starts_with($adresse, '//') ? $adresse : $parDefaut;
    }

    /* ------------------------------------------------------------
       Recherche de crèmeries (accueil et API /api/stores)
      ------------------------------------------------------------ */

    /**
     * Lit, valide et normalise les critères de recherche reçus dans l'adresse.
     *
     * Retourne ['filtres' => [...], 'erreurs' => [...]].
     * Un critère invalide est retiré des filtres et son message est ajouté aux erreurs.
     */
    protected function filtresRecherche(array $source): array
    {
        // Seulement du texte 
        $source = array_map(fn ($valeur) => is_scalar($valeur) ? (string) $valeur : '', $source);

        $filtres = [
            'q'           => '',
            'province_id' => null,
            'city_id'     => null,
            'min_rating'  => null,
            'sort'        => 'name',
            'latitude'    => null,
            'longitude'   => null,
        ];
        $erreurs = [];

        // Nom de la crèmerie
        $q = trim((string) ($source['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $erreurs['q'] = 'La recherche doit contenir 100 caractères ou moins.';
        } else {
            $filtres['q'] = $q;
        }

        // Province
        if (($source['province_id'] ?? '') !== '') {
            $provinceId = filter_var($source['province_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($provinceId === false || !(new Province())->selectId($provinceId)) {
                $erreurs['province_id'] = 'Cette province n\'existe pas.';
            } else {
                $filtres['province_id'] = $provinceId;
            }
        }

        // Ville (doit appartenir à la province choisie)
        if (($source['city_id'] ?? '') !== '') {
            $villeId = filter_var($source['city_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $ville = $villeId !== false ? (new City())->selectId($villeId) : false;

            if (!$ville) {
                $erreurs['city_id'] = 'Cette ville n\'existe pas.';
            } elseif ($filtres['province_id'] !== null && (int) $ville['province_id'] !== $filtres['province_id']) {
                $erreurs['city_id'] = 'Cette ville ne fait pas partie de la province choisie.';
            } else {
                $filtres['city_id'] = $villeId;
            }
        }

        // Note minimale
        if (($source['min_rating'] ?? '') !== '') {
            $note = filter_var($source['min_rating'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);

            if ($note === false) {
                $erreurs['min_rating'] = 'La note minimale doit être un nombre entier de 1 à 5.';
            } else {
                $filtres['min_rating'] = $note;
            }
        }

        // Tri
        $tri = (string) ($source['sort'] ?? 'name');
        if ($tri === '') {
            $tri = 'name';
        }

        if (!in_array($tri, Shop::TRIS, true)) {
            $erreurs['sort'] = 'Ce tri n\'existe pas. Valeurs permises : ' . implode(', ', Shop::TRIS) . '.';
        } elseif ($tri === 'proximity') {
            // Le tri par proximité a besoin de la position du visiteur
            $latitude = filter_var($source['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($source['longitude'] ?? '', FILTER_VALIDATE_FLOAT);

            if ($latitude === false || $longitude === false || abs($latitude) > 90 || abs($longitude) > 180) {
                $erreurs['sort'] = 'Le tri par proximité demande une latitude (-90 à 90) et une longitude (-180 à 180) valides.';
            } else {
                $filtres['sort'] = 'proximity';
                $filtres['latitude'] = round($latitude, 6);
                $filtres['longitude'] = round($longitude, 6);
            }
        } else {
            $filtres['sort'] = $tri;
        }

        return ['filtres' => $filtres, 'erreurs' => $erreurs];
    }

    /* ------------------------------------------------------------
       Outils de l'API JSON
      ------------------------------------------------------------ */

    /**
     * Répond par une erreur JSON et arrête le traitement.
     * Format toujours identique : { "erreur": "message" }, plus « erreurs » (champ => message) si utile.
     */
    protected function erreurApi(int $code, string $message, array $erreurs = []): never
    {
        $reponse = ['erreur' => $message];

        if (!empty($erreurs)) {
            $reponse['erreurs'] = $erreurs;
        }

        View::json($reponse, $code);
        exit;
    }

    /**
     * 401 si personne n'est connecté.
     */
    protected function exigerConnexionApi(): void
    {
        if (!Auth::estConnecte()) {
            $this->erreurApi(401, 'Connectez-vous pour effectuer cette action.');
        }
    }

    /**
     * 403 si le jeton CSRF (en-tête X-Jeton-CSRF) est absent ou invalide.
     */
    protected function verifierJetonApi(): void
    {
        if (!Session::jetonCsrfValide()) {
            $this->erreurApi(403, 'La page a expiré. Rechargez-la, puis réessayez.');
        }
    }
}
