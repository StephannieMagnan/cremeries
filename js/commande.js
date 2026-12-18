/**
 * Commande à partir du menu de la fiche d'une crèmerie
 *
 * - Calcule le total pendant que le client choisit les quantités.
 * - Vérifie chaque quantité (nombre entier de 0 au maximum) et bloque l'envoi
 *   si aucun produit n'est choisi.
 *
 * Sans JavaScript, le formulaire est envoyé tel quel.
 */
(function () {
    const formulaire = document.querySelector("form[data-commande]");

    if (!formulaire) {
        return;
    }

    const champs = Array.from(formulaire.querySelectorAll("input[data-prix]"));
    const zoneTotal = formulaire.querySelector("[data-total-commande]");
    const zoneErreur = formulaire.querySelector("[data-erreur-commande]");
    const montant = new Intl.NumberFormat("fr-CA", { style: "currency", currency: "CAD" });

    /**
     * Vrai si la quantité est un entier entre 0 et le maximum du champ.
     */
    function quantiteValide(champ) {
        const valeur = champ.value.trim();
        return valeur === "" || (/^\d+$/.test(valeur) && Number(valeur) <= Number(champ.max));
    }

    function afficherErreur(message) {
        zoneErreur.textContent = message;
        zoneErreur.hidden = message === "";
    }

    /**
     * Recalcule le total et marque les quantités invalides.
     */
    function actualiser() {
        let total = 0;
        let nombre = 0;

        champs.forEach(function (champ) {
            const valide = quantiteValide(champ);
            champ.toggleAttribute("aria-invalid", !valide);

            if (valide && champ.value.trim() !== "") {
                const quantite = Number(champ.value);
                total += quantite * Number(champ.dataset.prix);
                nombre += quantite;
            }

            // Un produit choisi est mis en évidence
            champ.closest(".menu-item").classList.toggle("menu-item--selected", valide && Number(champ.value) > 0);
        });

        zoneTotal.hidden = false;
        zoneTotal.querySelector("strong").textContent = montant.format(total);

        return nombre;
    }

    formulaire.addEventListener("input", function () {
        actualiser();
        if (champs.every(quantiteValide)) {
            afficherErreur("");
        }
    });

    formulaire.addEventListener("submit", function (evenement) {
        const nombre = actualiser();
        const invalide = champs.find(function (champ) {
            return !quantiteValide(champ);
        });

        if (invalide) {
            evenement.preventDefault();
            afficherErreur("La quantité de chaque produit doit être un nombre entier de 0 à " + invalide.max + ".");
            invalide.focus();
        } else if (nombre === 0) {
            evenement.preventDefault();
            afficherErreur("Choisissez au moins un produit à commander.");
            champs[0].focus();
        }
    });

    actualiser();
})();
