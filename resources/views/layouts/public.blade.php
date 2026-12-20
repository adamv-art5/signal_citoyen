<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SignalCitoyen') · SignalCitoyen</title>
    <meta name="description" content="@yield('description', 'SignalCitoyen : signalez les problèmes de votre quartier et suivez leur résolution sur une carte en temps réel.')">
    <meta name="theme-color" content="#0b3b43">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|dm-sans:400,500,600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/signal.css') }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#contenu">Aller au contenu</a>

    <header class="pub-nav" id="pubNav">
        <div class="sc-container pub-nav__inner">
            <a href="{{ route('home') }}" class="brand" aria-label="SignalCitoyen, retour à l'accueil">
                <x-application-logo /> <span>Signal<b>Citoyen</b></span>
            </a>

            <nav class="pub-nav__links" aria-label="Navigation principale">
                <a class="pub-nav__link" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Accueil</a>
                <a class="pub-nav__link" href="{{ route('carte') }}" @if(request()->routeIs('carte')) aria-current="page" @endif>Carte</a>
                <a class="pub-nav__link" href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>À propos</a>
            </nav>

            <div class="pub-nav__actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="sc-btn sc-btn--primary sc-btn--sm">Mon espace <x-icon name="arrow-right" :size="16" /></a>
                @else
                    <a href="{{ route('login') }}" class="sc-btn sc-btn--ghost sc-btn--sm">Connexion</a>
                    <a href="{{ route('register') }}" class="sc-btn sc-btn--primary sc-btn--sm">Créer un compte</a>
                @endauth
            </div>

            <button class="icon-btn pub-nav__burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="pubNav">
                <x-icon name="menu" />
            </button>
        </div>
    </header>

    <main id="contenu">
        @yield('content')
    </main>

    @hasSection('hide_footer')
    @else
        <footer class="footer">
            <div class="sc-container">
                <div class="footer__grid">
                    <div>
                        <a href="{{ route('home') }}" class="brand"><x-application-logo /> <span>Signal<b>Citoyen</b></span></a>
                        <p style="margin-top:14px;max-width:340px">Une plateforme simple pour signaler un problème dans votre quartier et suivre sa résolution, en toute transparence.</p>
                    </div>
                    <div>
                        <h4>Explorer</h4>
                        <ul>
                            <li><a href="{{ route('home') }}">Accueil</a></li>
                            <li><a href="{{ route('carte') }}">Carte des signalements</a></li>
                            <li><a href="{{ route('about') }}">À propos</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4>Mon compte</h4>
                        <ul>
                            @auth
                                <li><a href="{{ route('dashboard') }}">Mon espace</a></li>
                            @else
                                <li><a href="{{ route('login') }}">Connexion</a></li>
                                <li><a href="{{ route('register') }}">Créer un compte</a></li>
                            @endauth
                            <li><a href="{{ route('signaler') }}">Signaler un problème</a></li>
                        </ul>
                    </div>
                </div>
                <div class="footer__bottom">
                    <span>© {{ date('Y') }} SignalCitoyen · Projet académique</span>
                    <span>Fait avec Laravel &amp; Leaflet</span>
                </div>
            </div>
        </footer>
    @endif

    <script src="{{ asset('js/signal.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
