/**
 * Images dynamiques du formulaire de crèmerie
 *
 * - Un seul champ d'image au départ.
 * - Bouton « Ajouter une image » jusqu'au maximum 3.
 * - Chaque champ supplémentaire peut être retiré.
 * - Aperçu quand l'adresse est valide; message d'erreur si l'image ne se charge pas.
 *
 * Sans JavaScript, les 3 champs restent affichés et le serveur ignore les champs vides.
 * Le serveur valide de nouveau toutes les adresses.
 */
(function () {
    const groupe = document.querySelector("fieldset[data-images]");

    if (!groupe) {
        return;
    }

    const maximum = Number(groupe.dataset.images) || 3;
    const liste = groupe.querySelector(".image-fields");
    const MESSAGE_CHARGEMENT = "Impossible de charger cette image. Vérifiez l'adresse.";

    /* ------------------------------------------------------------
       Ajout et retrait des champs
       ------------------------------------------------------------ */

    const boutonAjouter = document.createElement("button");
    boutonAjouter.type = "button";
    boutonAjouter.className = "btn btn--secondary";
    boutonAjouter.textContent = "+ Ajouter une image";
    liste.after(boutonAjouter);

    /**
     * Champs d'image présents dans la page.
     */
    function blocs() {
        return liste.querySelectorAll(".image-field");
    }

    /**
     * Renumérote les champs, ajoute les boutons Retirer
     * et cache le bouton Ajouter quand le maximum est atteint.
     */
    function actualiser() {
        blocs().forEach(function (bloc, index) {
            const numero = index + 1;
            const champ = bloc.querySelector("input");
            const etiquette = bloc.querySelector("label");

            champ.id = "image_" + numero;
            etiquette.htmlFor = champ.id;
            etiquette.textContent = "Adresse de l'image " + numero;
            champ.required = index === 0;

            let retirer = bloc.querySelector("[data-retirer]");

            if (index > 0 && !retirer) {
                retirer = document.createElement("button");
                retirer.type = "button";
                retirer.className = "btn btn--danger";
                retirer.dataset.retirer = "";
                retirer.textContent = "Retirer ce champ";
                bloc.querySelector(".field").append(retirer);
            }

            if (retirer) {
                retirer.setAttribute("aria-label", "Retirer l'image " + numero);
            }
        });

        boutonAjouter.hidden = blocs().length >= maximum;
    }

    /**
     * Ajoute un champ vide en copiant le premier.
     */
    function ajouterChamp() {
        if (blocs().length >= maximum) {
            return;
        }

        const nouveau = blocs()[0].cloneNode(true);
        const champ = nouveau.querySelector("input");

        champ.value = "";
        champ.removeAttribute("aria-invalid");
        champ.removeAttribute("aria-describedby");
        delete champ.dataset.erreurImage;
        nouveau.classList.remove("field--invalid");
        nouveau.querySelectorAll(".field__error, [data-retirer]").forEach(function (element) {
            element.remove();
        });
        nouveau.querySelector(".field").classList.remove("field--invalid");
        nouveau.querySelector(".image-field__preview").replaceChildren();

        liste.append(nouveau);
        actualiser();
        champ.focus();
    }

    boutonAjouter.addEventListener("click", ajouterChamp);

    // Retirer un champ.
    liste.addEventListener("click", function (evenement) {
        const bouton = evenement.target.closest("[data-retirer]");

        if (!bouton) {
            return;
        }

        bouton.closest(".image-field").remove();
        actualiser();

        // Le focus va au bouton Ajouter
        boutonAjouter.focus();
    });

    /* ------------------------------------------------------------
       Aperçu et vérification du chargement
       ------------------------------------------------------------ */

    /**
     * Demande à validation.js d'afficher ou de retirer le message du champ.
     */
    function revalider(champ) {
        champ.dispatchEvent(new FocusEvent("focusout", { bubbles: true }));
    }

    /**
     * Affiche l'aperçu de l'image, ou un message si elle ne se charge pas.
     */
    function apercu(champ) {
        const zone = champ.closest(".image-field").querySelector(".image-field__preview");
        const adresse = champ.value.trim();

        delete champ.dataset.erreurImage;
        zone.replaceChildren();

        // Adresse vide ou mal formée : pas d'aperçu (validation.js affiche le message)
        if (adresse === "" || !champ.validity.valid) {
            return;
        }

        const image = new Image();
        image.alt = "Aperçu de l'image " + champ.id.replace("image_", "");

        image.addEventListener("load", function () {
            if (champ.value.trim() === adresse) {
                zone.replaceChildren(image);
                revalider(champ);
            }
        });

        image.addEventListener("error", function () {
            if (champ.value.trim() === adresse) {
                champ.dataset.erreurImage = MESSAGE_CHARGEMENT;
                revalider(champ);
            }
        });

        image.src = adresse;
    }

    // Aperçu quand on quitte le champ ou qu'on colle une adresse
    liste.addEventListener("change", function (evenement) {
        if (evenement.target.matches("input[type=url]")) {
            apercu(evenement.target);
        }
    });

    /* ------------------------------------------------------------
       Départ : un seul champ
       ------------------------------------------------------------ */

    liste.querySelectorAll(".image-field[data-vide]").forEach(function (bloc) {
        bloc.remove();
    });

    actualiser();
})();
