@props([
    'titre',
    'variant' => 'outline',
])

@php
    $titreMinuscule = strtolower($titre);

    $icon = str_contains($titreMinuscule, 'produit')
        ? 'cube'
        : (str_contains($titreMinuscule, 'panier')
            ? 'shopping-cart'
            : 'wallet');
@endphp

<div class="grid auto-rows-min rounded border-b-2 p-4 uppercase md:grid-cols-2">
    <div class="flex items-center gap-2 text-xl font-bold">
        <flux:icon
            :name="$icon"
            :variant="$variant"
        />

        <span>{{ $titre }}</span>
    </div>

    <div class="md:text-right">
        @if (str_contains($titreMinuscule, 'produit'))
            <flux:badge color="blue" icon="cube">
                2 000
            </flux:badge>
        @endif
    </div>
</div>
