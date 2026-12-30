@props([
    'title' => 'TipPingu — Platform Dukungan Kreator',
    'description' => 'TipPingu adalah platform dukungan kreator berbasis QRIS dengan voice note, donasi multimedia, notifikasi realtime, streaming overlay, dan keamanan ledger append-only.',
])

<!doctype html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#080808">
    <meta property="og:site_name" content="TipPingu">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ asset('assets/tippingu-icon-192.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/tippingu-icon-192.png') }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="sk-ambient min-h-screen text-sk-text antialiased">
    {{ $slot }}

    <x-toast />

    @stack('scripts')
</body>
</html>
