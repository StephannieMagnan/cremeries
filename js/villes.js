/**
 * Villes selon la province
 *
 * Quand la province change, une requête POST est envoyée à /api/cities
 * avec l'identifiant de la province. La liste des villes est remplacée.
 *
 * Utilisation : <select data-villes="id_du_select_des_villes">
 * Un événement « villes-chargees » est envoyé sur la liste des villes une fois remplie.
 */
(function () {
    const base = document.body.dataset.base || "";
    const listesProvinces = document.querySelectorAll("select[data-villes]");

    /**
     * Remplace les options de la liste des villes.
     */
    function remplirVilles(selectVilles, villes) {
        const premiere = new Option(selectVilles.dataset.optionVide || "Choisir…", "");
        selectVilles.replaceChildren(premiere);

        villes.forEach(function (ville) {
            selectVilles.append(new Option(ville.name, ville.id));
        });
    }

    /**
     * Affiche (ou retire) un message d'erreur sous la liste des villes.
     */
    function afficherErreur(selectVilles, message) {
        const bloc = selectVilles.closest(".field");
        let erreur = bloc.querySelector(".field__error[data-api]");

        if (!message) {
            if (erreur) {
                erreur.remove();
            }
            return;
        }

        if (!erreur) {
            erreur = document.createElement("span");
            erreur.className = "field__error";
            erreur.dataset.api = "";
            erreur.setAttribute("role", "alert");
            bloc.append(erreur);
        }
        erreur.textContent = message;
    }

    listesProvinces.forEach(function (selectProvince) {
        const selectVilles = document.getElementById(selectProvince.dataset.villes);

        if (!selectVilles) {
            return;
        }

        selectProvince.addEventListener("change", async function () {
            afficherErreur(selectVilles, "");

            if (selectProvince.value === "") {
                remplirVilles(selectVilles, []);
                return;
            }

            selectVilles.disabled = true;
            selectVilles.setAttribute("aria-busy", "true");

            try {
                const reponse = await fetch(base + "/api/cities", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ province_id: Number(selectProvince.value) }),
                });

                const donnees = await reponse.json();

                if (!reponse.ok) {
                    throw new Error(donnees.erreur || "Les villes n'ont pas pu être chargées.");
                }

                remplirVilles(selectVilles, donnees);
                selectVilles.dispatchEvent(new CustomEvent("villes-chargees"));
            } catch (erreur) {
                remplirVilles(selectVilles, []);
                afficherErreur(selectVilles, "Les villes n'ont pas pu être chargées. Réessayez dans un instant.");
            } finally {
                selectVilles.disabled = false;
                selectVilles.removeAttribute("aria-busy");
            }
        });
    });
})();
