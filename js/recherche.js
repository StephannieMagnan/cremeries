/**
 * Recherche, filtres et tri de l'accueil, sans rechargement de la page
 *
 * - Les critères du formulaire sont envoyés à l'API /api/stores;
 * - les cartes, le nombre de résultats et la pagination sont remplacés par les résultats reçus;
 * - les critères sont gardés dans l'adresse : la page peut être
 *   partagée ou rechargée, et les boutons Précédent / Suivant du navigateur fonctionnent;
 * - tri par proximité : la position est demandée au navigateur (géolocalisation), puis envoyée
 *   au dans latitude et longitude. En cas de refus, un message est affiché et le tri
 *   par nom est utilisé.
 *
 * Sans JavaScript, le formulaire est envoyé normalement et le serveur affiche les résultats.
 */
(function () {
    const formulaire = document.querySelector("form[data-recherche]");
    const section = document.querySelector("[data-resultats]");

    if (!formulaire || !section || !window.Cremeries) {
        return;
    }

    const { base, appelApi, creerEtoiles } = window.Cremeries;
    const zone = section.querySelector("[data-zone-resultats]");
    const nombre = section.querySelector("[data-nombre-resultats]");
    const titre = section.querySelector("#titre-resultats");
    const messageGeo = formulaire.querySelector("[data-message-geo]");
    const champTri = formulaire.elements.sort;
    const optionProximite = champTri.querySelector("[data-proximite]");
    const modeleCarte = document.getElementById("modele-carte");
    const modeleVide = document.getElementById("modele-aucun-resultat");

    /** Critères par défaut. */
    const PAR_DEFAUT = { sort: "name", page: "1" };

    /** Requête en cours : annulée si une recherche plus récente est lancée. */
    let requeteEnCours = null;

    /** Délai avant la recherche pendant la saisie du nom. */
    let minuterie = null;

    // Le tri par proximité n'est offert qu'avec JavaScript.
    optionProximite.hidden = false;
    optionProximite.disabled = false;

    // Champs cachés de la position.
    ["latitude", "longitude"].forEach(function (nom) {
        if (!formulaire.elements[nom]) {
            const champ = document.createElement("input");
            champ.type = "hidden";
            champ.name = nom;
            formulaire.append(champ);
        }
    });

    /* ------------------------------------------------------------
       Critères : formulaire ⇄ adresse
      ------------------------------------------------------------ */

    /**
     * Critères actifs du formulaire, sans les valeurs vides ni les valeurs par défaut.
     */
    function criteresDuFormulaire(page) {
        const criteres = new URLSearchParams();

        new FormData(formulaire).forEach(function (valeur, cle) {
            valeur = String(valeur).trim();

            if (valeur !== "" && PAR_DEFAUT[cle] !== valeur) {
                criteres.set(cle, valeur);
            }
        });

        // La position n'est utile qu'avec le tri par proximité
        if (criteres.get("sort") !== "proximity") {
            criteres.delete("latitude");
            criteres.delete("longitude");
        }

        if (page && page > 1) {
            criteres.set("page", page);
        }

        return criteres;
    }

    /**
     * Remet dans le formulaire les critères de l'adresse.
     */
    async function remplirFormulaire(criteres) {
        formulaire.elements.q.value = criteres.get("q") || "";
        formulaire.elements.min_rating.value = criteres.get("min_rating") || "";
        champTri.value = criteres.get("sort") || "name";
        formulaire.elements.latitude.value = criteres.get("latitude") || "";
        formulaire.elements.longitude.value = criteres.get("longitude") || "";

        const province = criteres.get("province_id") || "";
        const champProvince = formulaire.elements.province_id;

        if (champProvince.value !== province) {
            champProvince.value = province;
            await chargerVilles(province);
        }

        formulaire.elements.city_id.value = criteres.get("city_id") || "";
    }

    /**
     * Villes de la province, pour restaurer une ville de l'adresse.
     */
    async function chargerVilles(provinceId) {
        const champVille = formulaire.elements.city_id;
        const premiere = new Option(champVille.dataset.optionVide || "Toutes", "");

        champVille.replaceChildren(premiere);

        if (provinceId === "") {
            return;
        }

        try {
            const villes = await appelApi("/api/cities", { methode: "POST", donnees: { province_id: Number(provinceId) } });

            villes.forEach(function (ville) {
                champVille.append(new Option(ville.name, ville.id));
            });
        } catch (erreur) {
            // La recherche fonctionne quand même, sans la liste des villes
        }
    }

    /**
     * Adresse de l'accueil avec les critères.
     */
    function adresseAvec(criteres) {
        const texte = criteres.toString();

        return base + "/" + (texte ? "?" + texte : "");
    }

    /* ------------------------------------------------------------
       Recherche
      ------------------------------------------------------------ */

    /**
     * Interroge l'API et affiche les résultats.
     * ajouterHistorique : true pour une action de l'utilisateur,
     * false quand on revient en arrière.
     */
    async function rechercher(criteres, ajouterHistorique) {
        if (requeteEnCours) {
            requeteEnCours.abort();
        }
        requeteEnCours = new AbortController();

        section.setAttribute("aria-busy", "true");
        section.classList.add("is-loading");

        try {
            const resultats = await appelApi("/api/stores?" + criteres.toString(), { signal: requeteEnCours.signal });

            afficherResultats(resultats);

            if (ajouterHistorique) {
                // L'adresse reflète les critères réellement appliqués par le serveur
                const appliques = new URLSearchParams(resultats.criteres);
                if (resultats.page > 1) {
                    appliques.set("page", resultats.page);
                }
                history.pushState({ recherche: true }, "", adresseAvec(appliques));
            }
        } catch (erreur) {
            if (erreur.name === "AbortError") {
                return; // une recherche plus récente a pris le relais
            }
            afficherErreur(erreur.message);
        } finally {
            section.removeAttribute("aria-busy");
            section.classList.remove("is-loading");
        }
    }

    /**
     * Lance la recherche avec les critères du formulaire.
     */
    function rechercherDepuisFormulaire() {
        clearTimeout(minuterie);
        effacerErreur();
        rechercher(criteresDuFormulaire(1), true);
    }

    /* ------------------------------------------------------------
       Affichage
      ------------------------------------------------------------ */

    function afficherResultats(resultats) {
        const total = resultats.total;
        nombre.textContent = total + " crèmerie" + (total > 1 ? "s" : "") + " trouvée" + (total > 1 ? "s" : "");

        if (resultats.shops.length === 0) {
            zone.replaceChildren(modeleVide.content.cloneNode(true));
            return;
        }

        const liste = document.createElement("ul");
        liste.className = "shop-list";

        resultats.shops.forEach(function (shop) {
            const element = document.createElement("li");
            element.append(creerCarte(shop));
            liste.append(element);
        });

        zone.replaceChildren(liste);

        const pagination = creerPagination(resultats.page, resultats.pages, new URLSearchParams(resultats.criteres));
        if (pagination) {
            zone.append(pagination);
        }
    }

    /**
     * Carte retournable d'une crèmerie, à partir du modèle :
     * le recto, puis le verso.
     * Le texte est toujours placé avec textContent : aucune donnée n'est interprétée comme du HTML.
     */
    function creerCarte(shop) {
        const carteRetournable = modeleCarte.content.querySelector(".shop-flip").cloneNode(true);
        remplirRecto(carteRetournable.querySelector(".shop-flip__front"), shop);

        const carte = carteRetournable.querySelector(".shop-card");

        // Nom et lien vers la fiche
        const lien = carte.querySelector(".shop-card__name a");
        lien.href = shop.url;
        lien.textContent = shop.name;

        carte.querySelector(".shop-card__address").textContent = shop.address + ", " + shop.city + " (" + shop.province_code + ")";

        // Vignette
        const vignette = carte.querySelector(".shop-card__thumb");
        if (shop.image_url) {
            vignette.src = shop.image_url;
        } else {
            const vide = document.createElement("div");
            vide.className = "shop-card__thumb shop-card__thumb--empty";
            vide.setAttribute("aria-hidden", "true");
            vignette.replaceWith(vide);
        }

        // Description.
        const description = carte.querySelector(".shop-card__description");
        const texte = (shop.description || "").trim();
        if (texte === "") {
            description.remove();
        } else {
            description.textContent = texte.length > 140 ? texte.slice(0, 140).trim() + "…" : texte;
        }

        remplirNote(carte.querySelector(".rating"), shop.rating, shop.reviews_count);

        // Distance (tri par proximité)
        const distance = carte.querySelector(".shop-card__distance");
        if (shop.distance_km === null) {
            distance.remove();
        } else {
            distance.textContent = "À " + formaterNombre(shop.distance_km) + " km";
        }

        remplirFavori(carte, shop);

        return carteRetournable;
    }

    /**
     * Recto de la carte retournable : photo, nom et note des avis.
     */
    function remplirRecto(recto, shop) {
        recto.querySelector(".shop-flip__name").textContent = shop.name;
        remplirNote(recto.querySelector(".rating"), shop.rating, shop.reviews_count);

        const photo = recto.querySelector(".shop-flip__photo");
        if (shop.image_url) {
            photo.src = shop.image_url;
        } else {
            const vide = document.createElement("div");
            vide.className = "shop-flip__photo shop-flip__photo--empty";
            vide.textContent = "🍦";
            photo.replaceWith(vide);
        }
    }

    /**
     * Note en étoiles.
     */
    function remplirNote(element, note, nombreAvis) {
        if (nombreAvis === 0 || note === null) {
            element.removeAttribute("aria-label");
            element.textContent = "Aucun avis pour l'instant";
            return;
        }

        element.setAttribute("aria-label", "Note de " + formaterNombre(note) + " sur 5, " + nombreAvis + " avis");
        element.replaceChildren(creerEtoiles(Math.round(note)), " " + formaterNombre(note) + " (" + nombreAvis + " avis)");
    }

    /**
     * Cœur : formulaire (utilisateur connecté) ou lien vers la connexion (visiteur).
     */
    function remplirFavori(carte, shop) {
        const retour = adresseCourante();
        const formulaireFavori = carte.querySelector("form[data-favori]");

        // Sa propre crèmerie : pas de cœur
        if (formulaireFavori && shop.proprietaire) {
            formulaireFavori.remove();
            return;
        }

        if (formulaireFavori) {
            formulaireFavori.dataset.favori = shop.id;
            formulaireFavori.action = base + "/shops/" + shop.id + "/favorite";
            formulaireFavori.elements.retour.value = retour;

            const bouton = formulaireFavori.querySelector("button");
            bouton.dataset.nom = shop.name;
            bouton.setAttribute("aria-pressed", shop.favori ? "true" : "false");
            bouton.setAttribute("aria-label", (shop.favori ? "Retirer " : "Ajouter ") + shop.name + (shop.favori ? " des favoris" : " aux favoris"));
            bouton.textContent = shop.favori ? "♥" : "♡";
            return;
        }

        const lien = carte.querySelector("a.favorite-btn");
        if (lien) {
            lien.href = base + "/login?retour=" + encodeURIComponent(retour);
            lien.setAttribute("aria-label", "Connectez-vous pour ajouter " + shop.name + " aux favoris");
        }
    }

    /**
     * Pagination.
     */
    function creerPagination(page, pages, criteres) {
        if (pages <= 1) {
            return null;
        }

        const nav = document.createElement("nav");
        nav.className = "pagination";
        nav.setAttribute("aria-label", "Pages de résultats");

        const liste = document.createElement("ul");
        liste.className = "pagination__list";

        function lien(numero, texte, libelle, courant) {
            const parametres = new URLSearchParams(criteres);
            parametres.set("page", numero);

            const a = document.createElement("a");
            a.className = "pagination__link";
            a.href = base + "/?" + parametres.toString();
            a.dataset.page = numero;
            a.textContent = texte;
            a.setAttribute("aria-label", libelle);
            if (courant) {
                a.setAttribute("aria-current", "page");
            }

            const element = document.createElement("li");
            element.append(a);
            liste.append(element);
        }

        if (page > 1) {
            lien(page - 1, "‹", "Page précédente", false);
        }
        for (let numero = 1; numero <= pages; numero++) {
            lien(numero, String(numero), "Page " + numero, numero === page);
        }
        if (page < pages) {
            lien(page + 1, "›", "Page suivante", false);
        }

        nav.append(liste);

        return nav;
    }

    function afficherErreur(message) {
        effacerErreur();

        const alerte = document.createElement("div");
        alerte.className = "alert alert--error u-mb-4";
        alerte.setAttribute("role", "alert");
        alerte.dataset.erreurRecherche = "";

        const paragraphe = document.createElement("p");
        paragraphe.textContent = "Les résultats n'ont pas pu être mis à jour. " + message;
        alerte.append(paragraphe);

        zone.before(alerte);
    }

    function effacerErreur() {
        const alerte = section.querySelector("[data-erreur-recherche]");
        if (alerte) {
            alerte.remove();
        }
    }

    function formaterNombre(nombre) {
        return Number(nombre).toLocaleString("fr-CA", { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    }

    /**
     * Adresse de la page sans le chemin de base.
     */
    function adresseCourante() {
        const chemin = location.pathname.startsWith(base) ? location.pathname.slice(base.length) : location.pathname;

        return (chemin || "/") + location.search;
    }

    /* ------------------------------------------------------------
       Tri par proximité (géolocalisation)
      ------------------------------------------------------------ */

    /**
     * Demande la position du visiteur et la place dans les champs latitude et longitude.
     * Retourne true si la position est connue.
     */
    function demanderPosition() {
        return new Promise(function (resoudre) {
            if (!("geolocation" in navigator)) {
                resoudre(refuserProximite("La géolocalisation n'est pas disponible dans ce navigateur."));
                return;
            }

            messageGeo.textContent = "Recherche de votre position…";

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    formulaire.elements.latitude.value = position.coords.latitude.toFixed(6);
                    formulaire.elements.longitude.value = position.coords.longitude.toFixed(6);
                    messageGeo.textContent = "Crèmeries triées de la plus proche à la plus éloignée.";
                    resoudre(true);
                },
                function (erreur) {
                    const raisons = {
                        1: "Vous avez refusé l'accès à votre position.",
                        2: "Votre position n'a pas pu être déterminée.",
                        3: "La recherche de votre position a pris trop de temps.",
                    };
                    resoudre(refuserProximite(raisons[erreur.code] || "Votre position n'est pas disponible."));
                },
                { timeout: 10000, maximumAge: 300000 }
            );
        });
    }

    /**
     * Explique pourquoi le tri par proximité n'est pas possible et revient au tri par nom.
     */
    function refuserProximite(raison) {
        messageGeo.textContent = raison + " Les crèmeries sont triées par nom.";
        champTri.value = "name";
        formulaire.elements.latitude.value = "";
        formulaire.elements.longitude.value = "";

        return false;
    }

    /* ------------------------------------------------------------
       Événements
      ------------------------------------------------------------ */

    // Envoi du formulaire.
    formulaire.addEventListener("submit", function (evenement) {
        evenement.preventDefault();
        rechercherDepuisFormulaire();
    });

    // Saisie du nom.
    formulaire.elements.q.addEventListener("input", function () {
        clearTimeout(minuterie);
        minuterie = setTimeout(rechercherDepuisFormulaire, 350);
    });

    // Listes déroulantes
    formulaire.addEventListener("change", async function (evenement) {
        const champ = evenement.target;

        if (champ.name === "q") {
            return; // déjà traité pendant la saisie
        }

        if (champ === champTri) {
            if (champTri.value === "proximity") {
                await demanderPosition();
            } else {
                messageGeo.textContent = "";
            }
        }

        rechercherDepuisFormulaire();
    });

    // Effacer les critères
    document.addEventListener("click", function (evenement) {
        const effacer = evenement.target.closest("[data-effacer]");
        const pagination = evenement.target.closest(".pagination__link");

        if (effacer) {
            evenement.preventDefault();
            formulaire.reset();
            formulaire.elements.q.value = "";
            formulaire.elements.min_rating.value = "";
            champTri.value = "name";
            formulaire.elements.latitude.value = "";
            formulaire.elements.longitude.value = "";
            formulaire.elements.province_id.value = "";
            chargerVilles("");
            messageGeo.textContent = "";
            rechercherDepuisFormulaire();
            return;
        }

        // Pagination 
        if (pagination && section.contains(pagination)) {
            evenement.preventDefault();
            const page = Number(new URL(pagination.href, location.href).searchParams.get("page")) || 1;

            rechercher(criteresDuFormulaire(page), true).then(function () {
                titre.focus();
                section.scrollIntoView({ behavior: "smooth", block: "start" });
            });
        }
    });

    // Boutons Précédent / Suivant 
    window.addEventListener("popstate", async function () {
        const criteres = new URLSearchParams(location.search);

        await remplirFormulaire(criteres);
        messageGeo.textContent = "";
        rechercher(criteres, false);
    });

    // L'entrée actuelle de l'historique est aussi une recherche
    history.replaceState({ recherche: true }, "", location.href);
})();
