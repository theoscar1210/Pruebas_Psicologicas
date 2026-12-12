{{-- Open Graph / Twitter: vista previa del enlace al compartir en WhatsApp, Facebook, Telegram, X, etc. --}}
@php
    $ogImage = url('/images/og-image.jpg');
    $ogImageVer = @filemtime(public_path('images/og-image.jpg'));
    if ($ogImageVer) {
        $ogImage .= '?v=' . $ogImageVer;
    }
@endphp
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name', 'MenteClara') }}">
<meta property="og:title" content="@yield('og_title', config('app.name', 'MenteClara'))">
<meta property="og:description" content="@yield('og_description', 'Plataforma de pruebas psicológicas para la selección y evaluación de personal.')">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ config('app.name', 'MenteClara') }}">
<meta property="og:locale" content="es_ES">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="@yield('og_title', config('app.name', 'MenteClara'))">
<meta name="twitter:description" content="@yield('og_description', 'Plataforma de pruebas psicológicas para la selección y evaluación de personal.')">
<meta name="twitter:image" content="{{ $ogImage }}">
