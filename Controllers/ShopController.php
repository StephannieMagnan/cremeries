<?php

namespace App\Controllers;

use App\Models\City;
use App\Models\Product;
use App\Models\Province;
use App\Models\Review;
use App\Models\Shop;
use App\Models\ShopImage;
use App\Providers\Auth;
use App\Providers\Session;
use App\Providers\Televersement;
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

    /** Nombre d'avis par page sur la fiche. */
    public const AVIS_PAR_PAGE = 5;

    /* ------------------------------------------------------------
       Pages publiques
      ------------------------------------------------------------ */

    /**
     * GET /shops/{id} : fiche détaillée d'une crèmerie, avec son menu et ses avis.
     */
    public function show(int $id): void
    {
        $shop = new Shop();
        $cremerie = $shop->selectDetail($id);

        if (!$cremerie) {
            $this->arreterAvecErreur(404, 'Crèmerie introuvable', 'Cette crèmerie n\'existe pas ou a été retirée.');
        }

        $image = new ShopImage();
        $product = new Product();
        $review = new Review();

        // Avis : même pagination que l'accueil (?page=2); une page trop loin affiche la dernière page
        $nombrePages = max(1, (int) ceil($cremerie['reviews_count'] / self::AVIS_PAR_PAGE));
        $page = min($this->pageDemandee(), $nombrePages);

        // Erreurs et valeurs du formulaire d'avis envoyé sans JavaScript 
        $formulaireAvis = $_SESSION['formulaire_avis'][$id] ?? ['erreurs' => [], 'valeurs' => []];
        unset($_SESSION['formulaire_avis'][$id]);

        View::render('shops/show', [
            'menu'         => 'accueil',
            'shop'         => $cremerie,
            'images'       => $image->selectParCremerie($id),
            'produits'     => $product->selectParCremerie($id),
            'proprietaire' => Auth::id() === (int) $cremerie['owner_id'],
            'favoris'      => $this->favorisUtilisateur(),
            'avis'         => $review->selectParCremerie($id, $page, self::AVIS_PAR_PAGE),
            'page_avis'    => $page,
            'pages_avis'   => $nombrePages,
            'etat_avis'    => $this->etatAvis($review, $id),
            'erreurs_avis' => $formulaireAvis['erreurs'],
            'valeurs_avis' => $formulaireAvis['valeurs'],
            'avis_min'     => Review::COMMENTAIRE_MIN,
            'avis_max'     => Review::COMMENTAIRE_MAX,
            'etat_commande' => $this->etatCommande(),
            'quantite_max' => OrderController::QUANTITE_MAX,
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
            'menu'    => 'owned',
            'shops'   => $shop->selectParProprietaire(Auth::id()),
            'favoris' => $this->favorisUtilisateur(),
        ]);
    }

    /**
     * GET /shops/create : formulaire d'ajout.
     */
    public function create(): void
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);

        $this->afficherFormulaire(['images' => []]);
    }

    /**
     * POST /shops/create : valide puis enregistre la nouvelle crèmerie.
     */
    public function store(): void
    {
        Auth::exigerRole(Auth::ROLE_ADMIN);
        $this->verifierJeton('/shops/create');

        $donnees = $this->donneesFormulaire();
        $images = $this->imagesRecues([]);
        $erreurs = $this->valider($donnees, $images);

        if (!empty($erreurs)) {
            $this->afficherFormulaire($donnees + ['images' => $this->imagesGardees($images)], $erreurs);
            return;
        }

        $urls = $this->enregistrerImages($images);
        $shop = new Shop();

        try {
            $id = $shop->creerAvecImages($this->colonnes($donnees) + ['owner_id' => Auth::id()], $urls);
        } catch (\Throwable $erreur) {
            // Rien n'a été enregistré : les photos déjà copiées sont retirées
            array_map([Televersement::class, 'supprimer'], $urls);
            throw $erreur;
        }

        Session::ajouterMessage('succes', 'La crèmerie « ' . trim($donnees['name']) . ' » a été ajoutée. Ajoutez maintenant ses produits.');
        View::redirect('/shops/' . $id . '/products');
    }

    /**
     * GET /shops/{id}/edit : formulaire de modification.
     */
    public function edit(int $id): void
    {
        $cremerie = $this->exigerProprietaire($id);

        $this->afficherFormulaire($cremerie + ['images' => $this->imagesActuelles($id)]);
    }

    /**
     * POST /shops/{id}/edit : valide puis enregistre les modifications.
     */
    public function update(int $id): void
    {
        $this->exigerProprietaire($id);
        $this->verifierJeton('/shops/' . $id . '/edit');

        $donnees = $this->donneesFormulaire();
        $anciennes = $this->imagesActuelles($id);
        $images = $this->imagesRecues($anciennes);
        $erreurs = $this->valider($donnees, $images);

        if (!empty($erreurs)) {
            $this->afficherFormulaire($donnees + ['id' => $id, 'images' => $this->imagesGardees($images)], $erreurs);
            return;
        }

        $urls = $this->enregistrerImages($images);
        $shop = new Shop();

        try {
            $shop->modifierAvecImages($id, $this->colonnes($donnees), $urls);
        } catch (\Throwable $erreur) {
            array_map([Televersement::class, 'supprimer'], array_diff($urls, $anciennes));
            throw $erreur;
        }

        // Les photos remplacées ou retirées sont supprimées du dossier
        array_map([Televersement::class, 'supprimer'], array_diff($anciennes, $urls));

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
        $photos = $this->imagesActuelles($id);

        if ($shop->supprimerSiPossible($id)) {
            array_map([Televersement::class, 'supprimer'], $photos);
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
     * Ce que l'encadré « Donner mon avis » affiche pour l'utilisateur :
     *   visiteur   : invitation à se connecter;
     *   formulaire : client qui n'a pas encore donné son avis;
     *   deja       : client qui a déjà donné son avis (un seul avis par crèmerie);
     *   null       : administrateur (seuls les clients donnent leur avis).
     */
    private function etatAvis(Review $review, int $shopId): ?string
    {
        if (!Auth::estConnecte()) {
            return 'visiteur';
        }

        if (!Auth::aLeRole(Auth::ROLE_CLIENT)) {
            return null;
        }

        return $review->aDejaDonne(Auth::id(), $shopId) ? 'deja' : 'formulaire';
    }

    /**
     * Commande à partir du menu : visiteur, client
     * ou null (administrateurs : menu en lecture seule).
     */
    private function etatCommande(): ?string
    {
        if (!Auth::estConnecte()) {
            return 'visiteur';
        }

        return Auth::aLeRole(Auth::ROLE_CLIENT) ? 'client' : null;
    }

    /**
     * Photos actuelles de la crèmerie (chemins ou adresses), dans l'ordre.
     */
    private function imagesActuelles(int $shopId): array
    {
        $image = new ShopImage();

        return array_column($image->selectParCremerie($shopId), 'image_url');
    }

    /**
     * Photos choisies dans le formulaire.
     *
     * Chaque champ envoie un fichier 
     * En modification, la photo qu'il contenait, un nouveau fichier remplace la photo du champ; sans fichier, la photo
     * est gardée seulement si elle appartient bien à la crèmerie.
     * Un champ retiré ne renvoie rien : sa photo est supprimée.
     *
     * Retourne ['choix' => [['fichier' => …] ou ['url' => …], …], 'erreur' => message ou null].
     */
    private function imagesRecues(array $actuelles): array
    {
        $fichiers = $this->fichiersRecus('images');
        $gardees = is_array($_POST['images_actuelles'] ?? null) ? $_POST['images_actuelles'] : [];
        $choix = [];
        $erreur = null;

        for ($i = 0; $i < max(count($fichiers), count($gardees)); $i++) {
            $fichier = $fichiers[$i] ?? null;
            $gardee = is_string($gardees[$i] ?? null) && in_array($gardees[$i], $actuelles, true) ? $gardees[$i] : '';

            if ($fichier !== null && $fichier['error'] !== UPLOAD_ERR_NO_FILE) {
                $message = Televersement::erreur($fichier);

                if ($message !== null && $erreur === null) {
                    $erreur = 'La photo ' . (count($choix) + 1) . ' ' . $message;
                }
                // La photo remplacée est gardée en note : elle revient si le formulaire est réaffiché
                $choix[] = ['fichier' => $fichier, 'remplacee' => $gardee];
            } elseif ($gardee !== '') {
                $choix[] = ['url' => $gardee];
            }
        }

        if ($erreur === null && count($choix) === 0) {
            $erreur = 'Ajoutez au moins une photo.';
        } elseif ($erreur === null && count($choix) > self::MAX_IMAGES) {
            $erreur = 'Une crèmerie peut avoir au plus ' . self::MAX_IMAGES . ' photos.';
        }

        return ['choix' => $choix, 'erreur' => $erreur];
    }

    /**
     * Fichiers d'un champ <input type="file" name="…[]"> réorganisés : un tableau par fichier.
     */
    private function fichiersRecus(string $nom): array
    {
        $recus = $_FILES[$nom] ?? null;

        if (!is_array($recus) || !is_array($recus['name'] ?? null)) {
            return [];
        }

        $fichiers = [];

        foreach (array_keys($recus['name']) as $index) {
            $fichiers[] = [
                'name'     => $recus['name'][$index],
                'tmp_name' => $recus['tmp_name'][$index],
                'error'    => $recus['error'][$index],
                'size'     => $recus['size'][$index],
            ];
        }

        return $fichiers;
    }

    /**
     * Photos déjà enregistrées qui restent dans le formulaire réaffiché après une erreur.
     * Les nouveaux fichiers ne peuvent pas être remis dans un <input type="file"> : il faut les choisir de nouveau.
     */
    private function imagesGardees(array $images): array
    {
        $gardees = array_map(fn ($choix) => $choix['url'] ?? $choix['remplacee'], $images['choix']);

        return array_values(array_filter($gardees));
    }

    /**
     * Copie les nouveaux fichiers dans le dossier des photos et retourne la liste finale des chemins.
     */
    private function enregistrerImages(array $images): array
    {
        return array_map(
            fn ($choix) => $choix['url'] ?? Televersement::enregistrer($choix['fichier']),
            $images['choix']
        );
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
            // Coordonnées trouvées par geocodage.js (champs cachés) : un champ vide devient NULL (voir CRUD::filtrer)
            'latitude'    => $donnees['latitude'] ?? '',
            'longitude'   => $donnees['longitude'] ?? '',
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

        // Coordonnées 
        $latitude = trim((string) ($donnees['latitude'] ?? ''));
        $longitude = trim((string) ($donnees['longitude'] ?? ''));
        $validateur->champ('latitude', 'La latitude')->nombre()->entre(-90, 90)
            ->regle(fn () => $longitude !== '', 'La position de la crèmerie est incomplète.');
        $validateur->champ('longitude', 'La longitude')->nombre()->entre(-180, 180)
            ->regle(fn () => $latitude !== '', 'La position de la crèmerie est incomplète.');

        $erreurs = $validateur->erreurs();

        // Photos
        if ($images['erreur'] !== null) {
            $erreurs['images'] = $images['erreur'];
        } elseif (!empty($erreurs) && in_array(true, array_map(fn ($choix) => isset($choix['fichier']), $images['choix']), true)) {
            // Un fichier ne peut pas être remis dans le formulaire réaffiché
            $erreurs['images'] = 'Choisissez de nouveau vos nouvelles photos : elles ne peuvent pas être gardées quand le formulaire contient une erreur.';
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
            'taille_max' => Televersement::TAILLE_MAX,
            'types'      => array_keys(Televersement::TYPES),
        ]);
    }
}
