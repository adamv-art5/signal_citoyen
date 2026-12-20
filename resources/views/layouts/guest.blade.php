<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SignalCitoyen</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|dm-sans:400,500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/signal.css') }}">
</head>
<body>
    <div class="auth">
        <aside class="auth__side zellige">
            <a href="{{ route('home') }}" class="brand"><x-application-logo /> <span>Signal<b>Citoyen</b></span></a>
            <div>
                <h2>Votre quartier mérite d'être entendu.</h2>
                <p>Signalez un problème en quelques clics, suivez sa résolution et recevez une notification à chaque étape.</p>
                <div class="auth__pins" aria-hidden="true">
                    <span><i style="--c:var(--st-en_attente)"></i> En attente</span>
                    <span><i style="--c:var(--st-en_cours)"></i> En cours</span>
                    <span><i style="--c:var(--st-resolu)"></i> Résolu</span>
                </div>
            </div>
            <small style="color:#8fc0c7">© {{ date('Y') }} SignalCitoyen</small>
        </aside>

        <main class="auth__main">
            <div class="auth__card sc-card" style="box-shadow:var(--shadow-md)">
                <a href="{{ route('home') }}" class="brand auth__mobile-brand"><x-application-logo /> <span>Signal<b>Citoyen</b></span></a>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
