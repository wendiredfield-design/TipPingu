@props([
    'title' => 'Supportku',
    'description' => 'Platform dukungan kreator berbasis QRIS dengan notifikasi realtime, multimedia, dan keamanan ledger append-only.',
])

<!doctype html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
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
