<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Not on a local server: it has no https, so form submissions would fail there --}}
        @unless(app()->environment('local'))
        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
        @endunless

        <meta name="keywords" content="metroid,castlevania,metroidvania,metroidvania.gg,hollow knight,silksong,ender lilies,ender magnolia,ori and the blind forest, ori and the will of the wisps,grime,aeterna noctis,prince of persia the lost crown">
        <meta name="author" content="Metroidvania.GG">
        <meta name="robots" content="index, follow">
        
        {{-- <meta name="description" content="The #1 Information hub for Metroidvania fans. Find the latest and greatest Metroidvanias!"> --}}
        <meta name="google-adsense-account" content="ca-pub-7981802089975633">

        <title inertia>{{ config('app.name', 'Metroidvania.GG') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Favicon -->
        <link rel="icon" sizes="48x48" href="/assets/favicon.ico"/>
        <link rel="icon" type="image/svg+xml" sizes="any" href="/assets/favicon.svg"/>

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        @inertiaHead

        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-4F85GDK216"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'G-4F85GDK216');
        </script>

        <!-- Google Adsense -->
        <script 
            async 
            src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-7981802089975633"
            crossorigin="anonymous"
        ></script>
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>

</html>
