@props(['title' => 'Masuk'])
<!DOCTYPE html>
<html lang="id" class="is-loaded loader-skip">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | CMS {{ setting('nama_singkat', 'BPKPD') }}</title>
    <link rel="icon" href="{{ media(setting('logo'), asset('images/favicon-bpkpd.png')) }}">
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-navy-950 font-sans">
    {{ $slot }}
    @livewireScripts
</body>
</html>
