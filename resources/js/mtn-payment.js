import swal from "sweetalert";

let opening = false;
let active = null;
let timer = null;
let generation = 0;

async function json(response) {
    if (!(response.headers.get("content-type") || "").includes("application/json")) {
        const error = new Error("Session expirée ou réponse inattendue. Rechargez la page sans relancer le paiement.");
        error.auth = [401, 419].includes(response.status) || response.redirected;
        throw error;
    }
    const data = await response.json();
    if (!response.ok) {
        const error = new Error(Object.values(data.errors || {}).flat()[0] || data.message || "Requête impossible.");
        error.auth = [401, 419].includes(response.status);
        throw error;
    }
    return data;
}

function stop() {
    generation++;
    clearTimeout(timer);
    timer = null;
}

async function poll(myGeneration) {
    if (!active || myGeneration !== generation) return;
    try {
        const data = await json(await fetch(active.status_url, { headers: { Accept: "application/json" } }));
        if (myGeneration !== generation) return;
        const message = document.querySelector(".swal-modal [data-mtn-status]");
        if (["succeeded", "failed", "expired"].includes(data.status)) {
            stop();
            active = null;
            const success = data.status === "succeeded";
            // Une courte indication, puis actualiser le stock et le nouveau panier sans clic.
            await swal({
                title: success ? "Simulation réussie" : "Simulation non validée",
                text: success ? "Commande de démonstration terminée. Nouveau panier disponible. Aucun débit réel ; stock inchangé." : "Le panier reste disponible.",
                icon: success ? "success" : "info", buttons: false,
                timer: 1800, closeOnClickOutside: false, closeOnEsc: false,
            });
            window.location.reload();
            return;
        }
        if (message) message.textContent = data.needs_review
            ? "Vérification nécessaire. La vente n’est pas validée ; ne relancez pas de débit."
            : data.temporarily_unavailable
                ? "Connexion au service interrompue. Le suivi reprend automatiquement."
                : data.submitted ? "Résultat sandbox en attente…" : "En attente du client…";
    } catch (error) {
        const message = document.querySelector(".swal-modal [data-mtn-status]");
        if (message) message.textContent = error.message;
        if (error.auth) { stop(); return; }
    }
    // setTimeout après la réponse : aucune requête de suivi ne se chevauche.
    if (myGeneration === generation && active) timer = setTimeout(() => poll(myGeneration), 5000);
}

function show(payment, template) {
    active = payment;
    stop();
    const content = template.content.firstElementChild.cloneNode(true);
    content.querySelector("[data-mtn-qr]").src = payment.qr_image;
    content.querySelector("[data-mtn-link]").href = payment.url;
    content.querySelector("[data-mtn-status]").textContent =
        `À payer : ${new Intl.NumberFormat("fr-FR").format(payment.amount)} ${payment.currency}`;
    // Aucun bouton de validation : seul le serveur confirme la vente.
    swal({ content, buttons: false, closeOnClickOutside: false, closeOnEsc: false });
    poll(generation);
}

export async function ouvrirPaiementMtn(resumeOnly = false) {
    if (opening || active) return;
    const template = document.getElementById("mtn-payment-template");
    if (!template || (!resumeOnly && !template.dataset.orderId)) return;
    opening = true;
    try {
        let { payment } = await json(await fetch(template.dataset.currentUrl, {
            headers: { Accept: "application/json" },
        }));
        if (!payment && !resumeOnly) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!csrf) throw new Error("Jeton CSRF introuvable.");
            ({ payment } = await json(await fetch(template.dataset.url, {
                method: "POST",
                headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": csrf },
                body: JSON.stringify({ order_id: template.dataset.orderId }),
            })));
        }
        if (payment) show(payment, template);
        else if (resumeOnly) window.location.reload(); // La tâche a pu finaliser pendant le rechargement.
    } catch (error) {
        await swal("Paiement indisponible", error.message, "error");
    } finally { opening = false; }
}

export function reprendrePaiementMtn() {
    const template = document.getElementById("mtn-payment-template");
    if (template?.dataset.orderStatus === "pending_payment") ouvrirPaiementMtn(true);
}

// Arrêter le suivi si Livewire remplace la page.
document.addEventListener("livewire:navigating", () => { stop(); active = null; });
