/**
 * Position d'une crèmerie à partir de son adresse.
 *
 * Quand l'adresse ou la ville change, le script demande les coordonnées
 * à l'API Nominatim avec fetch, puis les place dans les champs
 * latitude et longitude. Le serveur s'en sert pour le tri par proximité de l'accueil.
 *
 * Si l'adresse est introuvable ou que l'API ne répond pas, les champs restent vides :
 * la crèmerie est enregistrée quand même et placée à la fin du tri par proximité.
 * Sans JavaScript, les coordonnées déjà enregistrées sont gardées.
 */
(function () {
    const formulaire = document.querySelector("form[data-valider]");
    const statut = document.querySelector("[data-statut-position]");

    if (!formulaire || !statut) {
        return;
    }

    const champs = formulaire.elements;
    const bouton = Array.from(champs).find(function (element) {
        return element.type === "submit";
    });

    // Numéro de la dernière demande : une réponse plus ancienne est ignorée
    let numeroDemande = 0;

    /**
     * Texte de l'option choisie dans un select, ou chaîne vide.
     */
    function texteChoisi(select) {
        return select.value === "" ? "" : select.options[select.selectedIndex].textContent.trim();
    }

    function afficherStatut(texte) {
        statut.textContent = texte;
        statut.hidden = texte === "";
    }

    /**
     * Construit l'adresse de l'API avec URL et URLSearchParams.
     */
    function construireUrlApi() {
        const url = new URL("https://nominatim.openstreetmap.org/search");

        url.searchParams.set("street", champs.address.value.trim());
        url.searchParams.set("city", texteChoisi(champs.city_id));
        url.searchParams.set("state", texteChoisi(champs.province_id));
        url.searchParams.set("country", "Canada");
        url.searchParams.set("format", "json");
        url.searchParams.set("limit", "1");

        return url;
    }

    /**
     * Demande les coordonnées de l'adresse à l'API et remplit les champs cachés.
     */
    async function chercherPosition() {
        // Il faut au moins l'adresse et la ville
        if (champs.address.value.trim() === "" || champs.city_id.value === "") {
            return;
        }

        numeroDemande++;
        const numero = numeroDemande;

        champs.latitude.value = "";
        champs.longitude.value = "";
        bouton.disabled = true;
        afficherStatut("Recherche de la position de la crèmerie…");

        try {
            const reponse = await fetch(construireUrlApi());

            if (!reponse.ok) {
                throw new Error("L'API a répondu avec une erreur : " + reponse.status);
            }

            const lieux = await reponse.json();

            // Une demande plus récente a été faite pendant l'attente
            if (numero !== numeroDemande) {
                return;
            }

            // Adresse introuvable
            if (!Array.isArray(lieux) || lieux.length === 0) {
                afficherStatut("Adresse introuvable : la crèmerie sera placée à la fin du tri par proximité.");
                return;
            }

            champs.latitude.value = Number(lieux[0].lat).toFixed(6);
            champs.longitude.value = Number(lieux[0].lon).toFixed(6);
            afficherStatut("Position de la crèmerie trouvée.");
        } catch (erreur) {
            console.error(erreur);

            if (numero === numeroDemande) {
                afficherStatut("La position n'a pas pu être trouvée : la crèmerie sera placée à la fin du tri par proximité.");
            }
        } finally {
            if (numero === numeroDemande) {
                bouton.disabled = false;
            }
        }
    }

    champs.address.addEventListener("change", chercherPosition);
    champs.city_id.addEventListener("change", chercherPosition);
})();
