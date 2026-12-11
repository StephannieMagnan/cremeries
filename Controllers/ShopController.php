<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Province;
use App\Models\Shop;
use App\Models\ShopImage;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\Validator;
use App\Providers\View;

/**
 * Crèmeries : fiche publique et gestion par leur propriétaire.
 * Un administrateur ne peut modifier ou supprimer que ses propres crèmeries.
 */
class ShopController extends Controller
{
    /** Nombre maximal d'images par crèmerie. */
    private const MAX_IMAGES = 3;

    /* ------------------------------------------------------------
       Pages publiques
      ------------------------------------------------------------ */

    /**
     * GET /shops/{id} : fiche détaillée d'une crèmerie.
     */
    public function show(int $id): void
    {
        $shop = new Shop();
        $cremerie = $shop->selectDetail($id);

        if (!$cremerie) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        $image = new ShopImage();

        View::render('shops/show', [
            'menu'         => 'accueil',
            'shop'         => $cremerie,
            'images'       => $image->selectParCremerie($id),
            'proprietaire' => Auth::id() === (int) $cremerie['owner_id'],
        ]);
    }

    /**
     * GET /shops/favorites : favoris du client connecté (sprint 3).
     */
    public function favorites(): void
    {
        Auth::exigerConnexion();

        View::render('a-venir', [
            'menu'  => 'favorites',
            'titre' => 'Mes favoris',
        ]);
    }

    /* ------------------------------------------------------------
       Gestion / Administrateur-propriétaire
      ------------------------------------------------------------ */

    /**
     * GET /shops/owned : crèmeries de l'administrateur connecté.
     */
    public function owned(): void
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        $shop = new Shop();

        View::render('shops/owned', [
            'menu'  => 'owned',
            'shops' => $shop->selectParProprietaire(Auth::id()),
        ]);
    }

    /**
     * GET /shops/create : formulaire d'ajout.
     */
    public function create(): void
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        $this->afficherFormulaire(['images' => ['']]);
    }

    /**
     * POST /shops/create : valide puis enregistre la nouvelle crèmerie.
     */
    public function store(): void
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);
        $this->verifierJeton('/shops/create');

        $donnees = $this->donneesFormulaire();
        $images = $this->imagesRecues($donnees);
        $erreurs = $this->valider($donnees, $images);

        if (!empty($erreurs)) {
            $this->afficherFormulaire($donnees + ['images' => $images], $erreurs);
            return;
        }

        $shop = new Shop();
        $id = $shop->creerAvecImages($this->colonnes($donnees) + ['owner_id' => Auth::id()], $images);

        Session::ajouterMessage('succes', 'La crèmerie « ' . trim($donnees['name']) . ' » a été ajoutée. Ajoutez maintenant ses produits.');
        View::redirect('/shops/' . $id . '/products');
    }

    /**
     * GET /shops/{id}/edit : formulaire de modification.
     */
    public function edit(int $id): void
    {
        $cremerie = $this->exigerProprietaire($id);

        $image = new ShopImage();
        $urls = array_column($image->selectParCremerie($id), 'image_url');

        $this->afficherFormulaire($cremerie + ['images' => $urls ?: ['']]);
    }

    /**
     * POST /shops/{id}/edit : valide puis enregistre les modifications.
     */
    public function update(int $id): void
    {
        $this->exigerProprietaire($id);
        $this->verifierJeton('/shops/' . $id . '/edit');

        $donnees = $this->donneesFormulaire();
        $images = $this->imagesRecues($donnees);
        $erreurs = $this->valider($donnees, $images);

        if (!empty($erreurs)) {
            $this->afficherFormulaire($donnees + ['id' => $id, 'images' => $images], $erreurs);
            return;
        }

        $shop = new Shop();
        $shop->modifierAvecImages($id, $this->colonnes($donnees), $images);

        Session::ajouterMessage('succes', 'La crèmerie « ' . trim($donnees['name']) . ' » a été modifiée.');
        View::redirect('/shops/owned');
    }

    /**
     * POST /shops/{id}/delete : supprime la crèmerie, ses images et ses produits.
     */
    public function delete(int $id): void
    {
        $cremerie = $this->exigerProprietaire($id);
        $this->verifierJeton('/shops/owned');

        $shop = new Shop();

        if ($shop->supprimerSiPossible($id)) {
            Session::ajouterMessage('succes', 'La crèmerie « ' . $cremerie['name'] . ' » a été supprimée.');
        } else {
            Session::ajouterMessage('avertissement', 'La crèmerie « ' . $cremerie['name'] . ' » ne peut pas être supprimée : des clients ont déjà commandé ses produits.');
        }

        View::redirect('/shops/owned');
    }

    /* ------------------------------------------------------------
       Outils du contrôleur
      ------------------------------------------------------------ */

    /**
     * Arrête le traitement si la crèmerie n'existe pas ou si elle n'appartient pas à l'administrateur connecté.
     * Retourne la crèmerie.
     */
    private function exigerProprietaire(int $id): array
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        $shop = new Shop();
        $cremerie = $shop->selectDetail($id);

        if (!$cremerie) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        if ((int) $cremerie['owner_id'] !== Auth::id()) {
            $this->arreterAvecErreur(403, 'Accès refusé', 'Seul le propriétaire de cette crèmerie peut la gérer.');
        }

        return $cremerie;
    }

    /**
     * Adresses d'images reçues (champs images[]), sans les champs vides.
     */
    private function imagesRecues(array $donnees): array
    {
        $images = is_array($donnees['images'] ?? null) ? $donnees['images'] : [];
        $images = array_map(fn ($url) => trim((string) $url), $images);

        return array_values(array_filter($images, fn ($url) => $url !== ''));
    }

    /**
     * Colonnes de la table shops à enregistrer.
     */
    private function colonnes(array $donnees): array
    {
        return [
            'name'        => $donnees['name'],
            'description' => $donnees['description'] ?? null,
            'address'     => $donnees['address'],
            'city_id'     => (int) $donnees['city_id'],
            'postal_code' => $this->normaliserCodePostal($donnees['postal_code']),
        ];
    }

    private function valider(array $donnees, array $images): array
    {
        $validateur = new Validator($donnees);

        $validateur->champ('name', 'Le nom')->requis()->max(100);
        $validateur->champ('description', 'La description')->max(1000);
        $validateur->champ('address', 'L\'adresse')->requis()->max(255);
        $validateur->champ('province_id', 'La province')->requis()->entier()
            ->regle(fn ($id) => (new Province())->selectId($id) !== false, 'Choisissez une province de la liste.');
        $validateur->champ('city_id', 'La ville')->requis()->entier()
            ->regle(fn ($id) => $this->villeDansProvince((int) $id, (int) ($donnees['province_id'] ?? 0)), 'Choisissez une ville de la province sélectionnée.');
        $validateur->champ('postal_code', 'Le code postal')->requis()->codePostal();

        $erreurs = $validateur->erreurs();

        // Images : de 1 à 3 adresses Web valides (http ou https)
        if (count($images) === 0) {
            $erreurs['images'] = 'Ajoutez au moins une image.';
        } elseif (count($images) > self::MAX_IMAGES) {
            $erreurs['images'] = 'Une crèmerie peut avoir au plus ' . self::MAX_IMAGES . ' images.';
        } else {
            foreach ($images as $index => $url) {
                $estUrl = filter_var($url, FILTER_VALIDATE_URL) !== false
                    && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);

                if (!$estUrl) {
                    $erreurs['images'] = 'L\'image ' . ($index + 1) . ' doit être une adresse complète, par exemple https://www.exemple.com/image.jpg.';
                    break;
                }
                if (mb_strlen($url) > 500) {
                    $erreurs['images'] = 'L\'adresse de l\'image ' . ($index + 1) . ' doit contenir 500 caractères ou moins.';
                    break;
                }
            }
        }

        return $erreurs;
    }

    private function afficherFormulaire(array $shop, array $erreurs = []): void
    {
        $province = new Province();
        $city = new City();
        $provinceId = (int) ($shop['province_id'] ?? 0);

        View::render('shops/form', [
            'menu'       => 'owned',
            'shop'       => $shop,
            'modifier'   => !empty($shop['id']),
            'erreurs'    => $erreurs,
            'provinces'  => $province->select('name'),
            'villes'     => $provinceId > 0 ? $city->selectParProvince($provinceId) : [],
            'max_images' => self::MAX_IMAGES,
        ]);
    }
}
