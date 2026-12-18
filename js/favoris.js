/**
 * Favoris sans rechargement
 *
 * Le cœur d'une carte est un formulaire (POST /shops/{id}/favorite) qui fonctionne sans JavaScript.
 * Ce script intercepte son envoi et appelle l'API POST /api/favorites. Ensuite :
 * - le bouton affiche l'action disponible (♡ Ajouter / ♥ Retirer);
 * - un message de confirmation ou d'erreur apparaît;
 * - sur la page Mes favoris, la carte retirée disparaît de la liste.
 *
 * Les événements fonctionne aussi pour les cartes ajoutées par recherche.js.
 */
(function () {
    if (!window.Cremeries) {
        return;
    }

    const { appelApi, afficherMessage } = window.Cremeries;

    /**
     * Met à jour un cœur selon l'état du favori.
     */
    function mettreAJourBouton(bouton, favori) {
        const nom = bouton.dataset.nom;

        bouton.setAttribute("aria-pressed", favori ? "true" : "false");
        bouton.setAttribute("aria-label", favori ? "Retirer " + nom + " des favoris" : "Ajouter " + nom + " aux favoris");
        bouton.textContent = favori ? "♥" : "♡";
    }

    /**
     * Page Mes favoris : retire la carte.
     */
    function retirerDeLaListe(shopId) {
        const liste = document.querySelector("[data-liste-favoris]");

        if (!liste) {
            return;
        }

        const formulaire = liste.querySelector('form[data-favori="' + shopId + '"]');
        if (formulaire) {
            formulaire.closest("li").remove();
        }

        const restants = liste.querySelectorAll("li").length;
        const compteur = document.querySelector("[data-nombre-favoris]");

        if (compteur) {
            compteur.textContent = restants + " crèmerie" + (restants > 1 ? "s" : "") + " favorite" + (restants > 1 ? "s" : "");
        }

        if (restants === 0) {
            liste.remove();
            const vide = document.querySelector("[data-favoris-vide]");
            if (vide) {
                vide.hidden = false;
            }
        }
    }

    document.addEventListener("submit", async function (evenement) {
        const formulaire = evenement.target.closest("form[data-favori]");

        if (!formulaire) {
            return;
        }

        evenement.preventDefault();

        const bouton = formulaire.querySelector("button");
        const shopId = Number(formulaire.dataset.favori);
        const ajouter = bouton.getAttribute("aria-pressed") !== "true";

        if (bouton.disabled) {
            return; // une demande est déjà en cours
        }
        bouton.disabled = true;

        try {
            const reponse = await appelApi("/api/favorites", {
                methode: "POST",
                donnees: { shop_id: shopId, favori: ajouter },
            });

            // Tous les cœurs de cette crèmerie sur la page
            document.querySelectorAll('form[data-favori="' + shopId + '"] button').forEach(function (autre) {
                mettreAJourBouton(autre, reponse.favori);
            });

            afficherMessage(reponse.message, "succes");

            if (!reponse.favori) {
                retirerDeLaListe(shopId);
            }
        } catch (erreur) {
            afficherMessage(erreur.message, "erreur");
        } finally {
            bouton.disabled = false;
        }
    });
})();
