@props(['title'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('kemenkum-ui.webp') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
        media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @notifyCss
</head>
<body class="bg-primary-white">
    @if(auth()->check() && session('show_app_intro'))
    <div class="app-intro" data-app-intro hidden aria-hidden="true">
        <div class="app-intro-card">
            <img src="{{ asset('kemenkum-ui.webp') }}" alt="" width="72" height="85">
            <span>Pasti Solusi</span>
        </div>
    </div>
    @endif
    <div class="app-submit-progress" data-submit-progress hidden>
        <span class="app-submit-progress-track" aria-hidden="true">
            <span class="app-submit-progress-line"></span>
        </span>
        <span class="app-submit-progress-label" role="status">Sedang menyimpan…</span>
    </div>
    <x-notify::notify class="notify"/>
    @if (session('success'))
        <p class="app-flash app-flash-success" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->has('error'))
        <p class="app-flash app-flash-error" role="alert">{{ $errors->first('error') }}</p>
    @endif
    {{ $slot }}
    @notifyJs
</body>
</html>
