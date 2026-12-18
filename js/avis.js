/**
 * Ajout d'un avis sans rechargement 
 *
 * validation.js vérifie d'abord le formulaire (note choisie, commentaire de 10 à 500 caractères).
 * Ensuite, ce script envoie l'avis à l'API POST /api/shops/{id}/reviews. Après un envoi réussi :
 * - le nouvel avis apparaît en haut de la liste;
 * - la note moyenne est mise à jour;
 * - le formulaire est retiré (un seul avis par client et par crèmerie);
 * - un message de confirmation est affiché.
 * En cas d'erreur, le message reçu du serveur est affiché sous le champ concerné ou dans l'encadré.
 *
 * Sans JavaScript, le formulaire est envoyé normalement (POST /shops/{id}/reviews).
 */
(function () {
    const formulaire = document.querySelector("form[data-avis]");

    if (!formulaire || !window.Cremeries) {
        return;
    }

    const { appelApi, afficherMessage, creerEtoiles } = window.Cremeries;
    const encadre = formulaire.closest("[data-encadre-avis]");
    const commentaire = formulaire.elements.comment;
    const compteur = formulaire.querySelector("[data-compteur]");
    const bouton = formulaire.querySelector("button[type=submit]");
    const modele = document.getElementById("modele-avis");

    /* ------------------------------------------------------------
       Compteur de caractères du commentaire
      ------------------------------------------------------------ */

    function mettreAJourCompteur() {
        compteur.textContent = commentaire.value.trim().length + " / " + commentaire.maxLength;
    }

    commentaire.addEventListener("input", mettreAJourCompteur);
    mettreAJourCompteur();

    /* ------------------------------------------------------------
       Affichage
      ------------------------------------------------------------ */

    /**
     * Ajoute l'avis en haut de la liste.
     */
    function ajouterAvis(avis) {
        const liste = document.querySelector("[data-liste-avis]");
        const vide = document.querySelector("[data-avis-vide]");
        const element = modele.content.querySelector(".review").cloneNode(true);

        element.querySelector(".review__author").textContent = avis.author;
        element.querySelector(".review__rating").setAttribute("aria-label", "Note de " + avis.rating + " sur 5");
        element.querySelector(".rating__stars").replaceWith(creerEtoiles(avis.rating));
        element.querySelector(".review__comment").textContent = avis.comment;

        // Date reçue : « 2026-12-16 14:05:00 »
        const date = avis.created_at.slice(0, 10);
        const temps = element.querySelector(".review__date");
        temps.dateTime = date;
        temps.textContent = date.split("-").reverse().join("/");

        liste.prepend(element);
        liste.hidden = false;
        if (vide) {
            vide.hidden = true;
        }
    }

    /**
     * Note moyenne sous le titre Avis des clients.
     */
    function mettreAJourResume(note) {
        const resume = document.querySelector("[data-resume-avis] .rating");

        if (!resume || note.reviews_count === 0) {
            return;
        }

        const moyenne = Number(note.rating).toLocaleString("fr-CA", { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        resume.setAttribute("aria-label", "Note de " + moyenne + " sur 5, " + note.reviews_count + " avis");
        resume.replaceChildren(creerEtoiles(Math.round(note.rating)), " " + moyenne + " (" + note.reviews_count + " avis)");
    }

    /**
     * Le formulaire est retiré : un client ne donne qu'un seul avis par crèmerie.
     */
    function remplacerFormulaire() {
        const merci = document.createElement("p");
        merci.className = "u-m-0";
        merci.textContent = "Merci! Votre avis a été publié.";
        merci.setAttribute("tabindex", "-1");

        formulaire.replaceWith(merci);
        merci.focus();
    }

    /**
     * Message d'erreur général, en haut de l'encadré.
     */
    function afficherErreurGenerale(message) {
        let alerte = encadre.querySelector("[data-erreur-avis]");

        if (!alerte) {
            alerte = document.createElement("div");
            alerte.className = "alert alert--error";
            alerte.setAttribute("role", "alert");
            alerte.dataset.erreurAvis = "";
            alerte.append(document.createElement("p"));
            formulaire.before(alerte);
        }

        alerte.querySelector("p").textContent = message;
    }

    function effacerErreurGenerale() {
        const alerte = encadre.querySelector("[data-erreur-avis]");
        if (alerte) {
            alerte.remove();
        }
    }

    /* ------------------------------------------------------------
       Envoi
      ------------------------------------------------------------ */

    formulaire.addEventListener("submit", async function (evenement) {
        if (evenement.defaultPrevented) {
            return;
        }

        evenement.preventDefault();
        effacerErreurGenerale();

        const note = formulaire.querySelector('input[name="rating"]:checked');

        bouton.disabled = true;
        bouton.setAttribute("aria-busy", "true");

        try {
            const reponse = await appelApi("/api/shops/" + formulaire.dataset.avis + "/reviews", {
                methode: "POST",
                donnees: { rating: note ? Number(note.value) : null, comment: commentaire.value },
            });

            ajouterAvis(reponse.avis);
            mettreAJourResume(reponse.note);
            remplacerFormulaire();
            afficherMessage(reponse.message, "succes");
        } catch (erreur) {
            const erreurs = erreur.erreurs || {};

            if (erreurs.rating && window.afficherErreurChamp) {
                window.afficherErreurChamp(formulaire.querySelector('input[name="rating"]'), erreurs.rating);
            }
            if (erreurs.comment && window.afficherErreurChamp) {
                window.afficherErreurChamp(commentaire, erreurs.comment);
            }

            afficherErreurGenerale(erreur.message);

            if (erreur.statut === 409) {
                formulaire.remove();
            }
        } finally {
            bouton.disabled = false;
            bouton.removeAttribute("aria-busy");
        }
    });
})();
