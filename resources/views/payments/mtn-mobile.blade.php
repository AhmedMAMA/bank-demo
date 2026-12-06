<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paiement — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/paid-mode.js'])
</head>
<body class="min-h-screen bg-neutral-100 p-4 text-neutral-900">
<main class="mx-auto mt-8 max-w-md space-y-5 rounded-2xl bg-white p-6 shadow-sm">
    <h1 class="text-xl font-bold">Simulation MTN Mobile Money</h1>
    <p class="rounded-lg bg-amber-100 p-3 font-semibold">MODE DÉMO — aucun débit réel</p>
    <p>Commande {{ $cart->reference }}</p>
    <p class="rounded-xl bg-neutral-100 p-4 text-xl font-bold">
        {{ number_format($payment->amount, 0, ',', ' ') }} {{ $payment->currency }}
    </p>
    <p class="text-sm">Requête sandbox : {{ number_format($payment->provider_amount, 0, ',', ' ') }} EUR fictifs.
        Le même nombre que le panier est utilisé pour le test : ce n'est pas une conversion XOF/EUR.</p>
    <form id="mtn-form" method="POST" action="{{ route('mtn.public.submit', ['token' => $token]) }}"
        data-status-url="{{ route('mtn.public.status', ['token' => $token]) }}"
        data-status="{{ $payment->status }}" data-submitted="{{ $payment->submitted_at ? '1' : '0' }}"
        class="space-y-4">
        @csrf
        <label for="phone" class="block font-semibold">Scénario de test</label>
        <select id="phone" name="phone" class="w-full rounded-lg border p-3" required>
            <option value="56733123453">Succès — 56733123453</option>
            <option value="46733123450">Échec — 46733123450</option>
        </select>
        <p class="text-sm text-neutral-500">Numéros fictifs du sandbox. Aucun numéro personnel ni code PIN.</p>
        <button type="submit" class="w-full rounded-lg bg-yellow-400 p-3 font-semibold disabled:opacity-50">
            Lancer la simulation
        </button>
        <p id="message" role="status" class="text-sm"></p>
    </form>
</main>
</body>
</html>
