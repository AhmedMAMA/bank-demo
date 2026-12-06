const form = document.getElementById("mtn-form");
if (form) {
    const submit = form.querySelector('[type="submit"]');
    const message = document.getElementById("message");
    let submitted = form.dataset.submitted === "1";
    let status = form.dataset.status;
    let sending = false;
    let timer;
    function update() { submit.disabled = sending || submitted || status !== "pending"; }
    async function json(response) {
        if (!(response.headers.get("content-type") || "").includes("application/json")) {
            throw new Error("Réponse indisponible. Le suivi continue, ne relancez pas le paiement.");
        }
        const data = await response.json();
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || "Requête impossible.");
        return data;
    }
    async function poll() {
        if (sending) { timer = setTimeout(poll, 5000); return; }
        try {
            const data = await json(await fetch(form.dataset.statusUrl, { headers: { Accept: "application/json" } }));
            submitted = data.submitted;
            status = data.status;
            const labels = {
                succeeded: "Simulation réussie. Aucun débit réel. La caisse se met à jour automatiquement.",
                failed: "Paiement refusé. Aucun encaissement confirmé. Adressez-vous au caissier.",
                expired: "Ce lien n’a pas été utilisé à temps et a expiré.",
                pending: submitted ? "Simulation en cours. Aucune autorisation réelle sur téléphone." : "Choisissez le scénario de démonstration.",
            };
            message.textContent = data.needs_review ? "Vérification nécessaire. Ne relancez pas le paiement." :
                data.temporarily_unavailable ? "Connexion MTN interrompue. Le suivi continue automatiquement." : labels[status];
            update();
        } catch (error) { message.textContent = error.message; }
        if (status === "pending") timer = setTimeout(poll, 5000);
    }
    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (sending || submitted || status !== "pending" || !form.reportValidity()) return;
        sending = true;
        update();
        try {
            message.textContent = "Envoi en cours…";
            const data = await json(await fetch(form.action, {
                method: "POST", headers: { Accept: "application/json" }, body: new FormData(form),
            }));
            submitted = true;
            message.textContent = data.message;
        } catch (error) {
            submitted = true; // Bloquer un renvoi tant que le serveur n'a pas clarifié l'état.
            message.textContent = error.message;
        } finally { sending = false; update(); }
    });
    update();
    poll();
    window.addEventListener("pagehide", () => clearTimeout(timer));
    window.addEventListener("pageshow", (event) => { if (event.persisted) poll(); });
}
