<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Province;
use App\Providers\MotDePasse;
use App\Providers\View;

/**
 * API JSON appelée par le JavaScript (fetch).
 *
 * Format des réponses :
 *   - succès : les données demandées;
 *   - erreur : { "erreur": "message" } avec un code HTTP 400, 404 ou 500.
 */
class ApiController extends Controller
{
    /**
     * POST /api/cities
     * Reçoit : { "province_id": 1 }
     * Retourne : [ { "id": 12, "name": "Sherbrooke" }, ... ]
     */
    public function cities(): void
    {
        $donnees = $this->donneesJson();
        $provinceId = filter_var($donnees['province_id'] ?? null, FILTER_VALIDATE_INT);

        if ($provinceId === false || $provinceId <= 0) {
            View::json(['erreur' => 'L\'identifiant de la province est manquant ou invalide.'], 400);
            return;
        }

        $province = new Province();

        if (!$province->selectId($provinceId)) {
            View::json(['erreur' => 'Cette province n\'existe pas.'], 404);
            return;
        }

        $city = new City();
        $villes = array_map(fn ($ville) => [
            'id'   => (int) $ville['id'],
            'name' => $ville['name'],
        ], $city->selectParProvince($provinceId));

        View::json($villes);
    }

    /**
     * POST /api/account/password/validate
     * Reçoit : { "password": "..." }
     * Retourne : { "valide": false, "criteres": [ { "cle": "longueur", "libelle": "...", "rempli": true }, ... ] }
     * Le mot de passe n'est pas enregistré.
     */
    public function validatePassword(): void
    {
        $donnees = $this->donneesJson();
        $motDePasse = $donnees['password'] ?? null;

        if (!is_string($motDePasse)) {
            View::json(['erreur' => 'Le mot de passe est manquant.'], 400);
            return;
        }

        View::json([
            'valide'   => MotDePasse::estValide($motDePasse),
            'criteres' => MotDePasse::criteres($motDePasse),
        ]);
    }
}
