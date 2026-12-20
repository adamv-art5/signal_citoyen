<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif SignalCitoyen</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|dm-sans:400,500,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/signal.css') }}">
    @stack('head')
</head>
<body class="app-body" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    @php
        $user = auth()->user();
        $unread = $user->unreadNotifications;
        $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp

    <a class="skip-link" href="#contenu">Aller au contenu</a>

    <div class="app-shell">
        <div class="app-overlay" x-show="menu" x-cloak x-transition.opacity @click="menu = false" aria-hidden="true"></div>

        @include('layouts.navigation')

        <div class="app-main">
            <header class="topbar">
                <div class="topbar__left">
                    <button type="button" class="icon-btn menu-btn" @click="menu = !menu" :aria-expanded="menu.toString()" aria-controls="sidebar" aria-label="Ouvrir le menu">
                        <x-icon name="menu" />
                    </button>
                    @if(! $user->hasRole('admin') && Route::has('signalements.create'))
                        <a href="{{ route('signalements.create') }}" class="sc-btn sc-btn--primary sc-btn--sm"><x-icon name="plus" :size="16" /> Nouveau signalement</a>
                    @endif
                </div>

                <div class="topbar__right">
                    <div class="dropdown"
                         x-data="{
                            open: false,
                            count: {{ $unread->count() }},
                            items: @js($unread->take(5)->map(fn ($n) => ['id' => $n->id, 'message' => $n->data['message'] ?? ''])->values()),
                            async refresh() {
                                try {
                                    const r = await fetch('{{ route('notifications.latest') }}', { headers: { 'Accept': 'application/json' } });
                                    const d = await r.json();
                                    this.count = d.count;
                                    this.items = d.items;
                                } catch (e) {}
                            },
                            init() { setInterval(() => this.refresh(), 10000); }
                         }"
                         @click.outside="open = false" @keydown.escape="open = false">
                        <button type="button" class="icon-btn" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true" aria-label="Notifications">
                            <x-icon name="bell" />
                            <span class="badge-dot" x-show="count > 0" x-text="count" x-cloak></span>
                        </button>

                        <div class="dropdown__panel" x-show="open" x-cloak x-transition.opacity.duration.150ms>
                            <div class="dropdown__head">Notifications</div>
                            <template x-for="n in items" :key="n.id">
                                <form method="POST" :action="'{{ url('/notifications') }}/' + n.id + '/read'">
                                    @csrf
                                    <button class="dropdown__item" x-text="n.message"></button>
                                </form>
                            </template>
                            <div class="dropdown__empty" x-show="items.length === 0">Tout est à jour, aucune notification.</div>
                            <div class="dropdown__foot">
                                <a href="{{ route('notifications.index') }}">Voir tout</a>
                                <form method="POST" action="{{ route('notifications.readAll') }}" x-show="count > 0">
                                    @csrf
                                    <button type="submit">Tout marquer comme lu</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="dropdown" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                        <button type="button" class="user-trigger" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true">
                            <span class="avatar" style="width:36px;height:36px;border-radius:11px;font-size:13px" aria-hidden="true">
                                @if($user->photo) <img src="{{ asset('storage/' . $user->photo) }}" alt=""> @else {{ $initials }} @endif
                            </span>
                            <span class="hide-sm">{{ \Illuminate\Support\Str::limit($user->name, 18) }}</span>
                            <x-icon name="chevron-down" :size="16" />
                        </button>
                        <div class="dropdown__panel" style="width:230px" x-show="open" x-cloak x-transition.opacity.duration.150ms>
                            <a class="dropdown__item" href="{{ route('profile.edit') }}">Mon profil</a>
                            <a class="dropdown__item" href="{{ route('home') }}">Retour au site</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown__item" style="color:#a1272f;font-weight:700">Se déconnecter</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            @isset($header)
                <div class="page-header">{{ $header }}</div>
            @endisset

            @if(session('success') || session('status') === 'profile-updated')
                <div class="flash flash--success" role="status"><x-icon name="check-circle" /> {{ session('success') ?? 'Profil mis à jour.' }}</div>
            @endif
            @if(session('error'))
                <div class="flash flash--error" role="alert"><x-icon name="alert" /> {{ session('error') }}</div>
            @endif

            <main id="contenu" class="app-content">
                @isset($slot) {{ $slot }} @endisset
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
