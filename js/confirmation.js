/**
 * Confirmation avant une suppression
 *
 * S'applique aux formulaires qui ont data-confirmer="Question?".
 * Sans JavaScript, la suppression se fait directement 
 * (le serveur protège quand même les données : propriétaire seulement, produits commandés conservés).
 */
(function () {
    const formulaires = document.querySelectorAll("form[data-confirmer]");

    formulaires.forEach(function (formulaire) {
        formulaire.addEventListener("submit", function (evenement) {
            if (!window.confirm(formulaire.dataset.confirmer)) {
                evenement.preventDefault();
            }
        });
    });
})();
