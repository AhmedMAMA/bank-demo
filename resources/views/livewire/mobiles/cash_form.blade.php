<div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white text-left shadow-sm dark:border-neutral-700 dark:bg-neutral-900">

    {{-- En-tête --}}
    <div class="flex items-center gap-3 border-b border-neutral-200 p-5 dark:border-neutral-700">
        <div class="flex size-12 items-center justify-center rounded-xl bg-green-100 text-green-600">
            <flux:icon name="banknotes" class="size-7" />
        </div>

        <div>
            <h2 class="text-lg font-bold text-neutral-900 dark:text-white">
                Paiement en espèces
            </h2>

            <p class="text-sm text-neutral-500">
                Vérifiez le montant remis avant d’encaisser.
            </p>
        </div>
    </div>

    <form
        action="{{ route('payments.cash') }}"
        method="POST"
        class="space-y-5 p-5"
    >
        @csrf

        {{-- Identifier le panier concerné --}}
        <input
            type="hidden"
            name="order_id"
            value="{{ $cart?->id }}"
        >

        <div class="flex items-center justify-between rounded-lg bg-neutral-100 p-3 text-neutral-900">
            <span>Montant à payer</span>

            <strong>
                {{ number_format($cart?->total_amount ?? 0, 0, ',', ' ') }}
                {{ $cart?->currency ?? 'XOF' }}
            </strong>
        </div>

        <div>
            <label
                for="cash_get"
                class="mb-2 block text-sm font-semibold text-neutral-700 dark:text-neutral-200"
            >
                Montant reçu
            </label>

            <div class="relative">
                <input
                    type="number"
                    name="cash_get"
                    id="cash_get"
                    min="{{ max(1, $cart?->total_amount ?? 0) }}"
                    step="1"
                    placeholder="0"
                    inputmode="numeric"
                    required
                    class="block w-full rounded-xl border border-neutral-300 bg-neutral-50 py-4 pl-4 pr-20 text-2xl font-semibold text-neutral-900 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-500/20 dark:border-neutral-600 dark:bg-neutral-800 dark:text-white"
                >

                <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-bold text-neutral-500">
                    {{ $cart?->currency ?? 'XOF' }}
                </span>
            </div>
        </div>

        {{-- Aperçu calculé en JavaScript --}}
        <div class="flex items-center justify-between text-neutral-900 dark:text-white">
            <span>Monnaie à rendre</span>

            <strong data-change-preview>
                —
            </strong>
        </div>

        {{-- Erreur de validation ou de requête --}}
        <p
            data-payment-error
            role="alert"
            class="text-sm text-red-600"
            hidden
        ></p>

        <div class="flex gap-3">
            <button
                type="button"
                data-cancel-payment
                class="flex-1 rounded-xl border border-neutral-300 px-4 py-3 text-neutral-700 disabled:opacity-50 dark:text-neutral-200"
            >
                Annuler
            </button>

            <button
                type="submit"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-green-600 px-4 py-3 font-semibold text-white hover:bg-green-700 disabled:opacity-50"
            >
                <flux:icon name="check-circle" class="size-5" />
                Encaisser
            </button>
        </div>
    </form>
</div>
