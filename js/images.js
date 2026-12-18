/**
 * Photos dynamiques du formulaire de crèmerie (<input type="file">)
 *
 * - Un seul champ de photo au départ.
 * - Bouton Ajouter une photo jusqu'au maximum de 3.
 * - Chaque champ supplémentaire peut être retiré (au moins un champ reste).
 * - Aperçu dès qu'un fichier est choisi; message si le fichier n'est pas une image
 *   JPG ou PNG, s'il dépasse 2 Mo ou s'il ne peut pas être lu.
 * - En modification, un champ montre sa photo actuelle; choisir un fichier la remplace.
 *
 * Sans JavaScript, les 3 champs restent affichés.
 */
(function () {
    const groupe = document.querySelector("fieldset[data-images]");

    if (!groupe) {
        return;
    }

    const maximum = Number(groupe.dataset.images) || 3;
    const tailleMax = Number(groupe.dataset.tailleMax) || 2 * 1024 * 1024;
    const types = (groupe.dataset.types || "").split(",");
    const liste = groupe.querySelector(".image-fields");

    /* ------------------------------------------------------------
       Ajout et retrait des champs
       ------------------------------------------------------------ */

    const boutonAjouter = document.createElement("button");
    boutonAjouter.type = "button";
    boutonAjouter.className = "btn btn--secondary";
    boutonAjouter.textContent = "+ Ajouter une photo";
    liste.after(boutonAjouter);

    function blocs() {
        return liste.querySelectorAll(".image-field");
    }

    /**
     * Photo déjà enregistrée dans ce champ.
     */
    function photoActuelle(bloc) {
        return bloc.querySelector('input[name="images_actuelles[]"]').value;
    }

    /**
     * Renumérote les champs, ajoute les boutons Retirer
     * et cache le bouton Ajouter quand le maximum est atteint.
     */
    function actualiser() {
        blocs().forEach(function (bloc, index) {
            const numero = index + 1;
            const champ = bloc.querySelector("input[type=file]");
            const etiquette = bloc.querySelector("label");

            champ.id = "image_" + numero;
            etiquette.htmlFor = champ.id;
            etiquette.textContent = (photoActuelle(bloc) ? "Remplacer la photo " : "Photo ") + numero;

            // Le premier champ est obligatoire.
            champ.required = index === 0 && photoActuelle(bloc) === "";

            let retirer = bloc.querySelector("[data-retirer]");

            if (index > 0 && !retirer) {
                retirer = document.createElement("button");
                retirer.type = "button";
                retirer.className = "btn btn--danger";
                retirer.dataset.retirer = "";
                retirer.textContent = "Retirer cette photo";
                bloc.querySelector(".field").append(retirer);
            }

            if (retirer) {
                retirer.setAttribute("aria-label", "Retirer la photo " + numero);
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
        const champ = nouveau.querySelector("input[type=file]");

        champ.value = "";
        champ.removeAttribute("aria-invalid");
        champ.removeAttribute("aria-describedby");
        delete champ.dataset.erreurImage;
        nouveau.querySelector('input[name="images_actuelles[]"]').value = "";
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

    // Retirer un champ   
    liste.addEventListener("click", function (evenement) {
        const bouton = evenement.target.closest("[data-retirer]");

        if (!bouton) {
            return;
        }

        bouton.closest(".image-field").remove();
        actualiser();
        boutonAjouter.focus();
    });

    /* ------------------------------------------------------------
       Aperçu et vérification du fichier
       ------------------------------------------------------------ */

    /**
     * Demande à validation.js d'afficher ou de retirer le message du champ.
     */
    function revalider(champ) {
        champ.dispatchEvent(new FocusEvent("focusout", { bubbles: true }));
    }

    /**
     * Message d'erreur du fichier choisi..
     */
    function erreurFichier(fichier) {
        if (!types.includes(fichier.type)) {
            return "Choisissez une image JPG, PNG ou WebP.";
        }
        if (fichier.size > tailleMax) {
            return "Cette image est trop lourde (" + Math.round(tailleMax / 1048576) + " Mo au plus).";
        }
        return "";
    }

    /**
     * Affiche l'aperçu du fichier choisi, ou remet la photo actuelle si le choix est annulé.
     */
    function apercu(champ) {
        const bloc = champ.closest(".image-field");
        const zone = bloc.querySelector(".image-field__preview");
        const numero = champ.id.replace("image_", "");
        const fichier = champ.files[0];

        delete champ.dataset.erreurImage;

        // Aucun fichier : la photo actuelle est gardée
        if (!fichier) {
            const actuelle = zone.dataset.actuelle;
            zone.replaceChildren();
            if (actuelle) {
                const image = new Image();
                image.src = actuelle;
                image.alt = "Photo " + numero + " actuelle";
                zone.append(image);
            }
            revalider(champ);
            return;
        }

        const message = erreurFichier(fichier);
        if (message) {
            champ.dataset.erreurImage = message;
            zone.replaceChildren();
            revalider(champ);
            return;
        }

        const image = new Image();
        image.alt = "Aperçu de la photo " + numero;

        image.addEventListener("load", function () {
            zone.replaceChildren(image);
            revalider(champ);
        });

        image.addEventListener("error", function () {
            champ.dataset.erreurImage = "Ce fichier ne peut pas être lu comme une image.";
            zone.replaceChildren();
            revalider(champ);
        });

        // Adresse temporaire du fichier, seulement pour l'aperçu
        image.src = URL.createObjectURL(fichier);
    }

    liste.addEventListener("change", function (evenement) {
        if (evenement.target.matches("input[type=file]")) {
            apercu(evenement.target);
        }
    });

    /* ------------------------------------------------------------
       Départ : un seul champ 
       ------------------------------------------------------------ */

    // Garde l'adresse des photos actuelles pour les réafficher si un choix est annulé
    blocs().forEach(function (bloc) {
        const image = bloc.querySelector(".image-field__preview img");
        if (image) {
            bloc.querySelector(".image-field__preview").dataset.actuelle = image.src;
        }
    });

    liste.querySelectorAll(".image-field[data-vide]").forEach(function (bloc) {
        bloc.remove();
    });

    actualiser();
})();
