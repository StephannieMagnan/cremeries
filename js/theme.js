/**
 * Thème clair ou sombre
 *
 * Par défaut, le site suit le thème du système d'exploitation.
 * Le bouton de l'en-tête permet de choisir l'autre thème : le choix est gardé
 * dans localStorage et appliqué à chaque visite.
 *
 * Ce fichier est chargé dans <head>, avant le CSS.
 */
(function () {
    const CLE = "theme";
    const racine = document.documentElement;
    const systemeSombre = window.matchMedia("(prefers-color-scheme: dark)");

    /**
     * Thème choisi par l'utilisateur.
     * localStorage peut être bloqué (navigation privée) : on suit alors le système.
     */
    function preferenceEnregistree() {
        try {
            const valeur = localStorage.getItem(CLE);
            return valeur === "light" || valeur === "dark" ? valeur : null;
        } catch (erreur) {
            return null;
        }
    }

    function enregistrer(theme) {
        try {
            localStorage.setItem(CLE, theme);
        } catch (erreur) {
            // Le choix s'applique quand même pour cette page
        }
    }

    /**
     * Thème affiché en ce moment.
     */
    function themeActuel() {
        return racine.dataset.theme || preferenceEnregistree() || (systemeSombre.matches ? "dark" : "light");
    }

    /**
     * Le bouton annonce l'action disponible : passer à l'autre thème.
     */
    function mettreAJourBouton() {
        const bouton = document.querySelector("[data-bouton-theme]");

        if (!bouton) {
            return;
        }

        const sombre = themeActuel() === "dark";
        bouton.querySelector(".theme-toggle__icone").textContent = sombre ? "☀" : "☾";
        bouton.querySelector(".theme-toggle__texte").textContent = sombre ? "Thème clair" : "Thème sombre";
        bouton.setAttribute("aria-label", sombre ? "Passer au thème clair" : "Passer au thème sombre");
    }

    // Sans préférence, aucun attribut : le CSS suit le système
    const preference = preferenceEnregistree();
    if (preference) {
        racine.dataset.theme = preference;
    }

    document.addEventListener("DOMContentLoaded", function () {
        const bouton = document.querySelector("[data-bouton-theme]");

        if (!bouton) {
            return;
        }

        bouton.hidden = false;
        mettreAJourBouton();

        bouton.addEventListener("click", function () {
            const nouveau = themeActuel() === "dark" ? "light" : "dark";

            racine.dataset.theme = nouveau;
            enregistrer(nouveau);
            mettreAJourBouton();
        });
    });

    // Si le thème du système change et que l'utilisateur n'a rien choisi, le bouton suit
    systemeSombre.addEventListener("change", function () {
        if (!preferenceEnregistree()) {
            mettreAJourBouton();
        }
    });
})();
