/**
 * Validation des formulaires côté client
 *
 * S'applique aux formulaires qui ont l'attribut data-valider.
 * Utilise les règles déjà écrites dans le HTML (required, type="email",
 * minlength, maxlength, pattern, max) et data-identique.
 * Un groupe de boutons radio (ex. la note d'un avis) est validé comme un seul champ :
 * son libellé est la légende du <fieldset> et son message est placé sous le groupe.
 *
 * Les messages s'affichent sous le champ concerné. Le formulaire n'est
 * pas envoyé tant qu'il reste une erreur. Le serveur valide de nouveau
 * toutes les données.
 */
(function () {
    const formulaires = document.querySelectorAll("form[data-valider]");

    /**
     * Libellé du champ (la légende du groupe pour un bouton radio).
     */
    function libelle(champ) {
        if (champ.type === "radio") {
            const legende = champ.closest("fieldset") && champ.closest("fieldset").querySelector("legend");
            return legende ? legende.textContent.trim() : "Ce champ";
        }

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

        // Groupe de boutons radio : une option doit être cochée si le groupe est obligatoire
        if (champ.type === "radio") {
            const coche = champ.form.querySelector('input[name="' + champ.name + '"]:checked');
            const message = champ.dataset.messageRequis || "Choisissez une option pour le champ « " + nom + " ».";
            return champ.required && !coche ? message : "";
        }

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

        // Image qui n'a pas pu être chargée 
        if (champ.dataset.erreurImage && valeur !== "") {
            return champ.dataset.erreurImage;
        }

        if (champ.validity.valueMissing || (champ.required && valeur === "")) {
            return "Le champ « " + nom + " » est obligatoire.";
        }
        if (champ.validity.typeMismatch && champ.type === "email") {
            return "Entrez une adresse valide, par exemple nom@domaine.ca.";
        }
        if (champ.validity.rangeUnderflow) {
            return "Le champ « " + nom + " » doit être de " + champ.min + " ou plus.";
        }
        if (champ.validity.stepMismatch) {
            return "Le champ « " + nom + " » doit avoir au plus deux décimales.";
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
            return champ.type === "date"
                ? "Le champ « " + nom + " » ne peut pas être dans le futur."
                : "Le champ « " + nom + " » doit être de " + champ.max + " ou moins.";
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
        const idErreur = "erreur-" + (champ.type === "radio" ? champ.name : champ.id);
        let erreur = document.getElementById(idErreur);

        // Tous les boutons du groupe reçoivent les attributs
        const cibles = champ.type === "radio"
            ? Array.from(champ.form.querySelectorAll('input[name="' + champ.name + '"]'))
            : [champ];

        if (message === "") {
            bloc.classList.remove("field--invalid");
            cibles.forEach(function (cible) {
                cible.removeAttribute("aria-invalid");
            });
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

        cibles.forEach(function (cible) {
            cible.setAttribute("aria-invalid", "true");

            // Le lecteur d'écran annonce le message avec le champ
            const decrit = (cible.getAttribute("aria-describedby") || "").split(" ").filter(Boolean);
            if (!decrit.includes(idErreur)) {
                decrit.push(idErreur);
                cible.setAttribute("aria-describedby", decrit.join(" "));
            }
        });
    }

    /**
     * Valide un champ et retourne true s'il est valide.
     */
    function validerChamp(champ) {
        const message = messageErreur(champ);
        afficherErreur(champ, message);

        return message === "";
    }

    /**
     * Champs à valider, lus au moment de la vérification :
     * les champs ajoutés par JavaScript sont inclus.
     */
    function champsDuFormulaire(formulaire) {
        const champs = formulaire.querySelectorAll("input:not([type=hidden]):not([disabled]), select, textarea");
        const groupesVus = [];

        // Un seul bouton par groupe radio
        return Array.from(champs).filter(function (champ) {
            if (champ.type !== "radio") {
                return true;
            }
            if (groupesVus.includes(champ.name)) {
                return false;
            }
            groupesVus.push(champ.name);
            return true;
        });
    }

    /**
     * Vrai si l'élément est un champ à valider.
     */
    function estUnChamp(element) {
        return element.matches("input:not([type=hidden]):not([disabled]), select, textarea");
    }

    /**
     * Affiche sous un champ un message reçu du serveur.
     */
    window.afficherErreurChamp = afficherErreur;

    formulaires.forEach(function (formulaire) {
        // Vérification quand on quitte un champ.
        formulaire.addEventListener("focusout", function (evenement) {
            if (estUnChamp(evenement.target)) {
                validerChamp(evenement.target);
            }
        });

        formulaire.addEventListener("input", function (evenement) {
            const champ = evenement.target;

            if (estUnChamp(champ) && champ.getAttribute("aria-invalid") === "true") {
                validerChamp(champ);
            }
        });

        formulaire.addEventListener("submit", function (evenement) {
            let premierInvalide = null;

            champsDuFormulaire(formulaire).forEach(function (champ) {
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
