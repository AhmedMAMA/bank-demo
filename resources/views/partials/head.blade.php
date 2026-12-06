<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title . ' - ' . config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
{{-- <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script> --}}


<meta name="csrf-token" content="{{ csrf_token() }}">
@fonts



@vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/jQuery.js', 'resources/js/paid-mode.js'])
@fluxAppearance

