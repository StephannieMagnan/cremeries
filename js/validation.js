/**
 * Validation des formulaires côté client
 *
 * S'applique aux formulaires qui ont l'attribut data-valider.
 * Utilise les règles déjà écrites dans le HTML (required, type="email",
 * minlength, maxlength, pattern, max) et l'attribut data-identique.
 *
 * Les messages s'affichent sous le champ concerné. Le formulaire n'est
 * pas envoyé tant qu'il reste une erreur. Le serveur valide de nouveau
 * toutes les données.
 */
(function () {
    const formulaires = document.querySelectorAll("form[data-valider]");

    /**
     * Libellé du champ.
     */
    function libelle(champ) {
        const etiquette = document.querySelector('label[for="' + champ.id + '"]');

        if (!etiquette) {
            return "Ce champ";
        }

        return etiquette.firstChild.textContent.trim();
    }

    /**
     * Message d'erreur du champ, ou une chaîne vide s'il est valide.
     */
    function messageErreur(champ) {
        const nom = libelle(champ);
        const valeur = champ.value.trim();

        if (champ.dataset.identique) {
            const autre = document.getElementById(champ.dataset.identique);

            if (valeur !== "" && autre && champ.value !== autre.value) {
                return champ.dataset.messageIdentique || "Les valeurs ne correspondent pas.";
            }
        }

        // Critères du mot de passe
        if (champ.dataset.regles && valeur !== "" && !champ.validity.tooShort) {
            const liste = document.getElementById(champ.dataset.regles);
            const critereManquant = liste && liste.querySelector("li:not(.is-valid)");

            if (critereManquant) {
                return "Le mot de passe ne respecte pas tous les critères.";
            }
        }

        if (champ.validity.valueMissing || (champ.required && valeur === "")) {
            return "Le champ « " + nom + " » est obligatoire.";
        }
        if (champ.validity.typeMismatch && champ.type === "email") {
            return "Entrez une adresse valide, par exemple nom@domaine.ca.";
        }
        if (champ.validity.tooShort) {
            return "Le champ « " + nom + " » doit contenir au moins " + champ.minLength + " caractères.";
        }
        if (champ.validity.tooLong) {
            return "Le champ « " + nom + " » doit contenir " + champ.maxLength + " caractères ou moins.";
        }
        if (champ.validity.patternMismatch) {
            return champ.dataset.messagePattern || "Le champ « " + nom + " » n'a pas le bon format.";
        }
        if (champ.validity.rangeOverflow) {
            return "Le champ « " + nom + " » ne peut pas être dans le futur.";
        }
        if (champ.validity.badInput) {
            return "Le champ « " + nom + " » n'est pas valide.";
        }

        return "";
    }

    /**
     * Affiche ou retire le message d'erreur près du champ.
     */
    function afficherErreur(champ, message) {
        const bloc = champ.closest(".field");
        const idErreur = "erreur-" + champ.id;
        let erreur = document.getElementById(idErreur);

        if (message === "") {
            bloc.classList.remove("field--invalid");
            champ.removeAttribute("aria-invalid");
            if (erreur) {
                erreur.remove();
            }
            return;
        }

        if (!erreur) {
            erreur = document.createElement("span");
            erreur.className = "field__error";
            erreur.id = idErreur;
            bloc.append(erreur);
        }

        erreur.textContent = message;
        bloc.classList.add("field--invalid");
        champ.setAttribute("aria-invalid", "true");

        // Le lecteur d'écran annonce le message avec le champ
        const decrit = (champ.getAttribute("aria-describedby") || "").split(" ").filter(Boolean);
        if (!decrit.includes(idErreur)) {
            decrit.push(idErreur);
            champ.setAttribute("aria-describedby", decrit.join(" "));
        }
    }

    /**
     * Valide un champ et retourne true s'il est valide.
     */
    function validerChamp(champ) {
        const message = messageErreur(champ);
        afficherErreur(champ, message);

        return message === "";
    }

    formulaires.forEach(function (formulaire) {
        const champs = formulaire.querySelectorAll("input:not([type=hidden]):not([disabled]), select, textarea");

        champs.forEach(function (champ) {
            // Vérification quand on quitte le champ
            champ.addEventListener("blur", function () {
                validerChamp(champ);
            });
            champ.addEventListener("input", function () {
                if (champ.getAttribute("aria-invalid") === "true") {
                    validerChamp(champ);
                }
            });
        });

        formulaire.addEventListener("submit", function (evenement) {
            let premierInvalide = null;

            champs.forEach(function (champ) {
                if (!validerChamp(champ) && premierInvalide === null) {
                    premierInvalide = champ;
                }
            });

            if (premierInvalide !== null) {
                evenement.preventDefault();
                premierInvalide.focus();
            }
        });
    });
})();
