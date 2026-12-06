<x-layouts::app :title="__('Dashboard')">
    <div class="grid items-start gap-4 md:grid-cols-2">

        {{-- CATALOGUE DES PRODUITS --}}
        <section
            class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
            <x-mobiles.cart-head titre="produits" />

            {{-- Recherche : envoie le texte dans ?search=... --}}
            <form action="{{ route('dashboard') }}" method="GET"
                class="flex flex-wrap items-center gap-2 border-b border-neutral-200 p-3 dark:border-neutral-700">
                <div class="min-w-0 flex-1">
                    <label for="product-search" class="sr-only">
                        Rechercher un produit
                    </label>

                    <input id="product-search" type="search" name="search" value="{{ $search }}"
                        placeholder="Rechercher un produit…" maxlength="100"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-500/20 dark:border-neutral-600 dark:bg-neutral-800 dark:text-white">
                </div>

                <flux:button type="submit" variant="primary" icon="magnifying-glass">
                    Rechercher
                </flux:button>

                @if ($search !== '')
                    <flux:button href="{{ route('dashboard') }}">
                        Effacer
                    </flux:button>
                @endif

                @error('search')
                    <p class="w-full text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </form>

            {{-- Résumé des résultats --}}
            @if ($search !== '')
                <p class="px-3 py-2 text-sm text-neutral-500">
                    {{ $product->total() }} résultat(s)
                    pour « {{ $search }} »
                </p>
            @endif

            {{-- Tableau et pagination --}}
            <x-mobiles.cart-info titre="produits" :value="$product" :locked="$cart?->status === 'pending_payment'" :locked="$cart?->status === 'pending_payment'" :locked="$cart?->status === 'pending_payment'" />
        </section>

        <div class="min-w-0 space-y-4">

            {{-- PANIER DU CAISSIER --}}
            <section
                class="flex flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <x-mobiles.cart-head titre="panier" />

                <x-mobiles.cart-info titre="panier" :value="$cartItems" :locked="$cart?->status === 'pending_payment'" :locked="$cart?->status === 'pending_payment'" :locked="$cart?->status === 'pending_payment'" :total="$cart?->total_amount ?? 0" :currency="$cart?->currency ?? 'XOF'" />
            </section>

            {{-- MOYENS DE PAIEMENT --}}
            <section
                class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <x-mobiles.cart-head titre="Paiement" />

                <div class="grid grid-cols-2 gap-2 p-3 sm:grid-cols-4">
                    @foreach ([
        'especes' => ['Espèces', 'banknotes'],
        'mobile' => ['Mobile Money', 'device-phone-mobile'],
        'carte' => ['Carte bancaire', 'credit-card'],
        'qr' => ['QR MTN démo', 'qr-code'],
    ] as $mode => [$label, $icon])
                        <button type="button" data-paiement="{{ $mode }}" @disabled($cartItems->isEmpty() || ($cart?->status === 'pending_payment' && !in_array($mode, ['mobile', 'qr'])))
                            class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-lg bg-neutral-100 p-3 transition hover:bg-neutral-200 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-neutral-800 dark:hover:bg-neutral-700">
                            <flux:icon :name="$icon" class="size-7" />

                            <span class="text-center text-xs font-semibold">
                                {{ $label }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    {{-- Formulaire utilisé par SweetAlert --}}
    <template id="cash-form-template" data-total="{{ $cart?->total_amount ?? 0 }}"
        data-currency="{{ $cart?->currency ?? 'XOF' }}">
        @include('livewire.mobiles.cash_form')
    </template>

    <template
        id="mtn-payment-template"
        data-order-status="{{ $cart?->status }}"
        data-order-id="{{ $cart?->id }}"
        data-url="{{ route('mtn.start') }}"
        data-current-url="{{ route('mtn.current') }}"
    >
        <div class="space-y-4 text-center">
            <h2 class="text-xl font-bold">
                Démo MTN Mobile Money
            </h2>

            <p class="text-sm text-neutral-500">
                Scannez le code pour choisir un scénario de test
                sur votre téléphone.
            </p>

            <img
                data-mtn-qr
                alt="Lien vers le paiement MTN"
                width="300"
                height="300"
                class="mx-auto max-w-full rounded-lg bg-white p-3"
            >

            <a
                data-mtn-link
                target="_blank"
                rel="noopener noreferrer"
                class="text-blue-600 underline"
            >
                Ouvrir le formulaire
            </a>

            <p data-mtn-status role="status" class="text-sm"></p>



            <p class="text-xs text-neutral-500">
                MODE DÉMO : confirmation automatique, aucun débit réel. Le panier reste disponible.
            </p>
        </div>
    </template>
</x-layouts::app>
