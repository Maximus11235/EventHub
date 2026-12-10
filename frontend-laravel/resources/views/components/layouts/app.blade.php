<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'EventHub — Laravel + Livewire' }}</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
    @livewireStyles
</head>
<body>
    <livewire:navbar />

    {{ $slot }}

    <livewire:toast-notification />

    @livewireScripts
</body>
</html>
