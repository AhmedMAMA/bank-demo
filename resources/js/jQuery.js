import swal from 'sweetalert';

// Envoyer une requête à Laravel et vérifier sa réponse.
async function envoyerRequete(url, method) {
    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content;

    if (!csrfToken) {
        throw new Error("Le jeton CSRF est introuvable.");
    }

    const response = await fetch(url, {
        method,
        headers: {
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken,
        },
    });

    const estJson = response.headers
        .get("content-type")
        ?.includes("application/json");

    if (!estJson) {
        throw new Error(
            `Réponse inattendue du serveur (HTTP ${response.status}).`
        );
    }

    const resultat = await response.json();

    if (!response.ok) {
        // Récupérer le premier message de validation Laravel.
        const premiereErreur = Object.values(
            resultat.errors ?? {}
        ).flat()[0];

        throw new Error(
            premiereErreur
            || resultat.message
            || "La requête a échoué."
        );
    }

    return resultat;
}

// Détecter les clics, y compris sur les icônes des boutons.
document.addEventListener('click', async (event) => {
    const bouton = event.target.closest(
        '.ajouter-produit, .supprimer-article'
    );

    if (!bouton || bouton.disabled) return;

    const suppression = bouton.classList.contains(
        'supprimer-article'
    );

    bouton.disabled = true;

    try {
        const confirme = await swal({
            title: suppression
                ? "Retirer cet article ?"
                : "Ajouter au panier ?",

            text: suppression
                ? `${bouton.dataset.nom} sera retiré entièrement du panier.`
                : `${bouton.dataset.nom} sera ajouté au panier.`,

            icon: suppression ? "warning" : "info",

            buttons: [
                "Annuler",
                suppression ? "Retirer" : "Ajouter",
            ],

            dangerMode: suppression,
        });

        if (!confirme) return;

        const resultat = await envoyerRequete(
            bouton.dataset.url,
            suppression ? "DELETE" : "POST"
        );

        await swal("Succès", resultat.message, "success");

        // Actualiser le panier et son total.
        window.location.reload();
    } catch (erreur) {
        await swal("Erreur", erreur.message, "error");
    } finally {
        bouton.disabled = false;
    }
});
