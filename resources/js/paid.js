import swal from "sweetalert";

// Empêcher l'ouverture de plusieurs formulaires espèces.
let paiementEspecesOuvert = false;

document.addEventListener("click", (event) => {
    const bouton = event.target.closest(
        'button[data-paiement="especes"]'
    );

    if (!bouton || bouton.disabled || paiementEspecesOuvert) return;

    ouvrirPaiementEspeces();
});

async function ouvrirPaiementEspeces() {
    const template = document.getElementById("cash-form-template");

    if (!template?.content.firstElementChild) {
        await swal("Erreur", "Le formulaire est introuvable.", "error");
        return;
    }

    const contenu = template.content.firstElementChild.cloneNode(true);
    const formulaire = contenu.querySelector("form");
    const champMontant = formulaire.elements.namedItem("cash_get");
    const champCommande = formulaire.elements.namedItem("order_id");

    const apercu = contenu.querySelector("[data-change-preview]");
    const erreur = contenu.querySelector("[data-payment-error]");
    const boutonAnnuler = contenu.querySelector("[data-cancel-payment]");
    const boutonEncaisser = formulaire.querySelector('[type="submit"]');

    const total = Number(template.dataset.total);
    const currency = template.dataset.currency || "XOF";

    if (!champCommande.value || !Number.isFinite(total)) {
        await swal("Erreur", "Aucun panier valide à encaisser.", "error");
        return;
    }

    paiementEspecesOuvert = true;

    const afficherMontant = (montant, devise = currency) =>
        `${new Intl.NumberFormat("fr-FR").format(montant)} ${devise}`;

    // Aperçu : Laravel vérifiera lui-même le montant.
    champMontant.addEventListener("input", () => {
        const montant = champMontant.valueAsNumber;

        if (champMontant.value === "") {
            apercu.textContent = "—";
        } else if (!Number.isFinite(montant) || montant < total) {
            apercu.textContent = "Montant insuffisant";
        } else {
            apercu.textContent = afficherMontant(montant - total);
        }
    });

    boutonAnnuler.addEventListener("click", () => {
        swal.close();
    });

    formulaire.addEventListener("submit", async (event) => {
        event.preventDefault();

        if (boutonEncaisser.disabled || !formulaire.reportValidity()) {
            return;
        }

        erreur.hidden = true;

        // Lire les champs avant de les désactiver.
        // FormData contient aussi le jeton créé par @csrf.
        const donnees = new FormData(formulaire);

        boutonEncaisser.disabled = true;
        boutonAnnuler.disabled = true;
        champMontant.disabled = true;

        let paiementEnregistre = false;

        try {
            const response = await fetch(formulaire.action, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                },
                body: donnees,
            });

            const estJson = response.headers
                .get("content-type")
                ?.includes("application/json");

            if (!estJson) {
                throw new Error(
                    "Réponse inattendue. Rechargez la page pour vérifier l’état de la commande avant de recommencer."
                );
            }

            const resultat = await response.json();

            if (!response.ok) {
                const premiereErreur = Object.values(
                    resultat.errors ?? {}
                ).flat()[0];

                throw new Error(
                    premiereErreur
                    || resultat.message
                    || "L’encaissement a échoué."
                );
            }

            paiementEnregistre = true;

            await swal(
                "Paiement enregistré",
                `Monnaie à rendre : ${afficherMontant(
                    resultat.change_amount,
                    resultat.currency
                )}`,
                "success"
            );

            // Afficher le panier vide et le stock actualisé.
            window.location.reload();
        } catch (e) {
            erreur.textContent = e.message;
            erreur.hidden = false;
        } finally {
            if (!paiementEnregistre) {
                boutonEncaisser.disabled = false;
                boutonAnnuler.disabled = false;
                champMontant.disabled = false;
            }
        }
    });

    try {
        await swal({
            content: contenu,
            buttons: false,
            closeOnClickOutside: false,
            closeOnEsc: false,
        });
    } finally {
        paiementEspecesOuvert = false;
    }
}
