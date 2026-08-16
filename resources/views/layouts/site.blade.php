<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="StitchFlow connects fashion designers and clients with smart delivery dates, fit intelligence, group orders, garment profit tracking and a digital wardrobe.">
    <meta property="og:title" content="StitchFlow — Your atelier, in perfect flow.">
    <meta property="og:description" content="Smart fits, clear delivery promises and a digital wardrobe—connected to the designer running every order.">
    <meta property="og:type" content="website"><meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/stitchflow-social-client-benefits.png') }}">
    <meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="{{ asset('images/stitchflow-social-client-benefits.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/stitchflow-logo.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/stitchflow-logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/stitchflow-logo.png') }}">
    <title>@yield('title', 'StitchFlow — Run your fashion business beautifully')</title>
    @vite(['resources/css/app.css', 'resources/css/analytics.css', 'resources/css/client-benefits.css', 'resources/css/legal.css', 'resources/js/app.js'])
</head>
<body>@yield('content')</body>
</html>
