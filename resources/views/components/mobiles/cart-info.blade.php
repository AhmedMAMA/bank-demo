@props([
    'titre',
    'value' => [],
    'total' => 0,
    'currency' => 'XOF',
    'locked' => false,
])

@php
    $estPanier = str_contains(strtolower($titre), 'panier');

    $estPagine = $value instanceof
        \Illuminate\Contracts\Pagination\LengthAwarePaginator;
@endphp

<div class="flex min-h-[540px] grow flex-col">
    <div class="overflow-x-auto">
        <table class="w-full table-auto">
            <thead class="border-b border-neutral-200 dark:border-neutral-700">
                <tr class="h-12">
                    <th class="px-3 text-left">
                        {{ $estPanier ? 'Articles' : 'Produits' }}
                    </th>

                    <th class="px-3 text-center">
                        {{ $estPanier ? 'Qté' : 'Stock' }}
                    </th>

                    <th class="px-3 text-right">
                        Prix unitaire
                    </th>

                    <th class="px-3 text-right">
                        {{ $estPanier ? 'Total / Action' : 'Actions' }}
                    </th>
                </tr>
            </thead>

            <tbody>
                @forelse ($value as $item)
                    <tr class="h-16 border-b border-neutral-200 dark:border-neutral-700">

                        {{-- Nom du produit --}}
                        <td class="px-3 py-2">
                            {{ $estPanier
                                ? $item->product_name
                                : $item->nom }}
                        </td>

                        {{-- Quantité commandée ou stock --}}
                        <td class="px-3 py-2 text-center">
                            @if ($estPanier)
                                {{ $item->quantity }}
                            @else
                                <flux:badge color="green">
                                    {{ max(0, $item->stock_available - $item->reserved_stock) }}
                                </flux:badge>
                            @endif
                        </td>

                        {{-- Prix unitaire --}}
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ number_format(
                                $estPanier
                                    ? $item->unit_price_amount
                                    : $item->price_unit,
                                0,
                                ',',
                                ' '
                            ) }}
                        </td>

                        {{-- Action différente selon le tableau --}}
                        <td class="px-3 py-2 text-right">
                            @if ($estPanier)
                                <div class="flex items-center justify-end gap-3">
                                    <span class="tabular-nums">
                                        {{ number_format(
                                            $item->line_total_amount,
                                            0,
                                            ',',
                                            ' '
                                        ) }}
                                    </span>

                                    <flux:button
                                        type="button"
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        class="supprimer-article"
                                        :disabled="$locked"
                                        data-nom="{{ $item->product_name }}"
                                        data-url="{{ route('cart.items.destroy', [
                                            'itemId' => $item->id
                                        ]) }}"
                                        aria-label="Retirer cet article du panier"
                                    />
                                </div>
                            @else
                                <flux:button
                                    type="button"
                                    size="sm"
                                    variant="primary"
                                    icon="plus"
                                    class="ajouter-produit"
                                    :disabled="$locked"
                                    data-nom="{{ $item->nom }}"
                                    data-url="{{ route('addproduct', [
                                        'produitId' => $item->id
                                    ]) }}"
                                >
                                    Ajouter
                                </flux:button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td
                            colspan="4"
                            class="p-6 text-center text-neutral-500"
                        >
                            {{ $estPanier
                                ? 'Votre panier est vide.'
                                : 'Aucun produit disponible.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($estPanier)
        {{-- Total de la commande --}}
        <div class="mt-auto flex h-14 items-center justify-between bg-green-700 px-3 font-bold text-white">
            <span>Total</span>

            <span class="tabular-nums">
                {{ number_format($total, 0, ',', ' ') }}
                {{ $currency }}
            </span>
        </div>
    @elseif ($estPagine)
        {{-- Pagination du catalogue --}}
        <div class="mt-auto border-t p-3">
            {{ $value->links() }}
        </div>
    @endif
</div>
