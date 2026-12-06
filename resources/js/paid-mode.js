import swal from "sweetalert";
import "./paid.js";
import "./mtn-client.js";
import { ouvrirPaiementMtn, reprendrePaiementMtn } from "./mtn-payment.js";

// Un seul listener pour les boutons MTN ; paid.js conserve celui des espèces.
document.addEventListener("click", async (event) => {
    const button = event.target.closest("button[data-paiement]");
    if (!button || button.disabled) return;
    if (button.dataset.paiement === "carte") {
        await swal("Paiement par carte", "Le paiement TPE n’est pas connecté dans cette version.", "info");
    } else if (["mobile", "qr"].includes(button.dataset.paiement)) {
        await ouvrirPaiementMtn();
    }
});

// Livewire peut remplacer la page sans recharger tout le navigateur.
document.addEventListener("livewire:navigated", reprendrePaiementMtn);
reprendrePaiementMtn();
