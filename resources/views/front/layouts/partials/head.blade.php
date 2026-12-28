<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - PMMBN</title>
    @php
        $defaultDescription = 'Pergerakan Mahasiswa Moderasi Beragama dan Bela Negara (PMMBN): organisasi mahasiswa untuk moderasi beragama dan bela negara.';

        // Canonical hanya menyimpan query yang membedakan isi halaman: page (>1) dan w (wilayah statistik).
        $canonicalQuery = request()->only(['page', 'w']);
        if ((int) ($canonicalQuery['page'] ?? 0) <= 1) {
            unset($canonicalQuery['page']);
        }
        $canonicalUrl = url()->current().($canonicalQuery ? '?'.\Illuminate\Support\Arr::query($canonicalQuery) : '');
    @endphp
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="description" content="@yield('meta_description', $defaultDescription)">

    <meta property="og:site_name" content="PMMBN">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title') - PMMBN">
    <meta property="og:description" content="@yield('meta_description', $defaultDescription)">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="@yield('og_image', asset('assets-front-pages/img/og-default.jpg'))">
    <meta name="twitter:card" content="summary_large_image">
    @stack('meta')

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/pmmbn.ico') }}" />

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" integrity="sha384-4LISF5TTJX/fLmGSxO53rV4miRxdg84mZsxmO8Rx5jGtp/LbrixFETvWa5a6sESd" crossorigin="anonymous">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" integrity="sha384-/rJKQnzOkEo+daG0jMjU1IwwY9unxt1NBw3Ef2fmOJ3PW/TfAg2KXVoWwMZQZtw9" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets-front-pages/css/style.css') }}?v={{ filemtime(public_path('assets-front-pages/css/style.css')) }}">
    <style>
    .page-transition-overlay {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.95);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        z-index: 9999;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    .page-transition-overlay.is-visible {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .page-transition-logo-wrap {
        position: relative;
        width: 140px;
        height: 140px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .page-transition-logo {
        width: 110px;
        height: 110px;
        border-radius: 50%;
        position: relative;
        z-index: 1;
    }

    .spinner-ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 4px solid transparent;
        border-top-color: var(--brand-color);
        border-right-color: var(--brand-gold);
    }

    .spinner-ring-outer {
        position: absolute;
        inset: -8px;
        border-radius: 50%;
        border: 2px solid transparent;
        border-top-color: rgba(139, 21, 21, 0.25);
        border-bottom-color: rgba(236, 171, 13, 0.25);
    }

    .page-transition-overlay.is-animating .spinner-ring {
        animation: spin 1.2s linear infinite;
    }

    .page-transition-overlay.is-animating .spinner-ring-outer {
        animation: spin-reverse 2s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    @keyframes spin-reverse {
        to { transform: rotate(-360deg); }
    }
</style>

    @stack('styles')
</head>
