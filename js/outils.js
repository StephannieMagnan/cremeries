/**
 * Outils communs aux scripts du site
 *
 * - Cremeries.appelApi() : appelle l'API JSON et gère toutes les erreurs de la même façon;
 * - Cremeries.afficherMessage() : affiche un message de confirmation ou d'erreur
 *   pour les actions faites sans rechargement;
 * - Cremeries.creerEtoiles() : étoiles d'une note.
 *
 * Chargé dans le gabarit commun, avant les scripts des pages.
 */
(function () {
    const base = document.body.dataset.base || "";
    const jeton = document.querySelector('meta[name="jeton-csrf"]');

    /**
     * Erreur d'un appel à l'API : message à afficher, code HTTP (0 si le serveur n'a pas répondu)
     * et erreurs par champ.
     */
    class ErreurApi extends Error {
        constructor(message, statut, erreurs) {
            super(message);
            this.name = "ErreurApi";
            this.statut = statut;
            this.erreurs = erreurs || {};
        }
    }

    /**
     * Appelle une adresse de l'API et retourne les données JSON reçues.
     * Lance une ErreurApi si le serveur ne répond pas, si la réponse n'est pas du JSON
     * ou si le code HTTP indique une erreur. Le message reçu du serveur est utilisé quand il existe.
     */
    async function appelApi(adresse, options) {
        options = options || {};

        const entetes = { Accept: "application/json" };
        const requete = {
            method: options.methode || "GET",
            headers: entetes,
            signal: options.signal,
        };

        if (options.donnees !== undefined) {
            entetes["Content-Type"] = "application/json";
            requete.body = JSON.stringify(options.donnees);
        }

        // Les requêtes qui modifient des données envoient le jeton de la session
        if (requete.method !== "GET" && jeton) {
            entetes["X-Jeton-CSRF"] = jeton.content;
        }

        let reponse;

        try {
            reponse = await fetch(base + adresse, requete);
        } catch (erreur) {
            if (erreur.name === "AbortError") {
                throw erreur; // requête remplacée par une plus récente
            }
            throw new ErreurApi("Impossible de joindre le serveur. Vérifiez votre connexion, puis réessayez.", 0);
        }

        let donnees = null;

        try {
            donnees = await reponse.json();
        } catch (erreur) {
            donnees = null; // réponse vide ou qui n'est pas du JSON
        }

        if (!reponse.ok || donnees === null) {
            const message = donnees && donnees.erreur
                ? donnees.erreur
                : "Le serveur a envoyé une réponse inattendue. Réessayez dans un instant.";

            throw new ErreurApi(message, reponse.status, donnees && donnees.erreurs);
        }

        return donnees;
    }

    /**
     * Affiche un message pendant quelques secondes en bas de l'écran.
     * type : succes,  avertissement  ou  erreur.
     */
    function afficherMessage(texte, type) {
        const zone = document.querySelector("[data-messages]");
        const classes = { succes: "success", avertissement: "warning", erreur: "error" };

        if (!zone) {
            return;
        }

        const message = document.createElement("div");
        message.className = "alert alert--" + (classes[type] || "success") + " toast";

        if (type === "erreur") {
            message.setAttribute("role", "alert");
        }

        const paragraphe = document.createElement("p");
        paragraphe.textContent = texte;
        message.append(paragraphe);
        zone.append(message);

        setTimeout(function () {
            message.remove();
        }, 5000);
    }

    /**
     * Étoiles d'une note de 0 à 5 : étoiles pleines, puis étoiles vides.
     * Décoratives : la note est lue dans le aria-label de l'élément parent.
     */
    function creerEtoiles(etoiles) {
        const pleines = document.createElement("span");
        pleines.className = "rating__stars";
        pleines.setAttribute("aria-hidden", "true");
        pleines.textContent = "★".repeat(etoiles);

        const vides = document.createElement("span");
        vides.className = "rating__stars-empty";
        vides.textContent = "★".repeat(5 - etoiles);
        pleines.append(vides);

        return pleines;
    }

    window.Cremeries = {
        base: base,
        appelApi: appelApi,
        afficherMessage: afficherMessage,
        creerEtoiles: creerEtoiles,
        ErreurApi: ErreurApi,
    };
})();
