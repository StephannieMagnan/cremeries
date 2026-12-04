/**
 * Mots de passe
 *
 * 1. Bouton Afficher / Masquer : change seulement le type du champ (password ↔ text),
 *    la valeur saisie n'est jamais effacée ni modifiée.
 * 2. Rétroaction progressive : pendant la saisie, l'API
 *    POST /api/account/password/validate indique les critères remplis.
 *    Les règles sont définies sur le serveur (classe MotDePasse).
 */
(function () {
    const base = document.body.dataset.base || "";

    /* ------------------------------------------------------------
       Afficher / masquer
       ------------------------------------------------------------ */

    const boutons = document.querySelectorAll(".password-field__toggle");

    boutons.forEach(function (bouton) {
        const champ = document.getElementById(bouton.getAttribute("aria-controls"));

        if (!champ) {
            return;
        }

        // Le bouton n'est utile qu'avec JavaScript : il est caché dans le HTML
        bouton.hidden = false;

        bouton.addEventListener("click", function () {
            const estMasque = champ.type === "password";

            champ.type = estMasque ? "text" : "password";
            bouton.textContent = estMasque ? "Masquer" : "Afficher";
            bouton.setAttribute("aria-pressed", String(estMasque));
        });
    });

    /* ------------------------------------------------------------
       Critères du mot de passe
       ------------------------------------------------------------ */

    const champMotDePasse = document.querySelector("[data-regles]");

    if (!champMotDePasse) {
        return;
    }

    const liste = document.getElementById(champMotDePasse.dataset.regles);
    let minuterie = null;
    let derniereRequete = null;

    /**
     * Coche ou décoche chaque critère de la liste.
     */
    function afficherCriteres(criteres) {
        criteres.forEach(function (critere) {
            const element = liste.querySelector('[data-critere="' + critere.cle + '"]');

            if (element) {
                element.classList.toggle("is-valid", critere.rempli);
            }
        });
    }

    /**
     * Demande au serveur quels critères sont remplis.
     */
    async function verifier() {
        const requete = Symbol("requete");
        derniereRequete = requete;

        try {
            const reponse = await fetch(base + "/api/account/password/validate", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ password: champMotDePasse.value }),
            });

            if (!reponse.ok) {
                throw new Error("Réponse " + reponse.status);
            }

            const donnees = await reponse.json();

            // On ignore une réponse arrivée après une requête plus récente
            if (requete === derniereRequete && Array.isArray(donnees.criteres)) {
                afficherCriteres(donnees.criteres);
            }
        } catch (erreur) {
            // Le serveur vérifiera à l'envoi du formulaire: on laisse simplement la liste telle quelle.
            console.warn("Validation du mot de passe indisponible :", erreur.message);
        }
    }

    // On attend avant d'interroger le serveur
    champMotDePasse.addEventListener("input", function () {
        clearTimeout(minuterie);
        minuterie = setTimeout(verifier, 250);
    });
})();
