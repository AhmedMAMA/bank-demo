@php
    $qrCode = \Linkxtr\QrCode\Facades\QrCode::size(300)
        ->format('svg')
        ->generate('https://www.youtube.com/');

    $qrCode = preg_replace('/<\?xml.*?\?>/s', '', (string) $qrCode);
@endphp

<div class="space-y-4">
    <h2 class="text-xl font-bold">
        Scanner le QR code
    </h2>

    <p class="text-sm text-neutral-500">
        Scannez ce code avec votre téléphone.
    </p>

    <div class="flex justify-center overflow-hidden rounded-xl bg-white p-4">
        {!! $qrCode !!}
    </div>
</div>
