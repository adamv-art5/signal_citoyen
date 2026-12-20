@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('admin');
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<aside class="sidebar zellige" :class="{ 'is-open': menu }" id="sidebar" aria-label="Menu latéral">
    <a href="{{ route('home') }}" class="brand"><x-application-logo /> <span>Signal<b>Citoyen</b></span></a>

    <nav aria-label="Navigation de l'application">
        @if($isAdmin)
            <p class="side-title">Administration</p>
            <x-side-link :href="route('admin.dashboard')" icon="layout-dashboard" :active="request()->routeIs('admin.dashboard')">Tableau de bord</x-side-link>
            <x-side-link :href="route('admin.signalements')" icon="clipboard-list" :active="request()->routeIs('admin.signalements', 'admin.show')">Tous les signalements</x-side-link>
            @if(Route::has('admin.users.index'))
                <x-side-link :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">Utilisateurs</x-side-link>
            @endif
            @if(Route::has('admin.categories.index'))
                <x-side-link :href="route('admin.categories.index')" icon="tag" :active="request()->routeIs('admin.categories.*')">Catégories</x-side-link>
            @endif
            @if(Route::has('admin.logs.index'))
                <x-side-link :href="route('admin.logs.index')" icon="activity" :active="request()->routeIs('admin.logs.*')">Journal d'activité</x-side-link>
            @endif
        @else
            <p class="side-title">Mon espace</p>
            <x-side-link :href="route('dashboard')" icon="layout-dashboard" :active="request()->routeIs('dashboard')">Tableau de bord</x-side-link>
            <x-side-link :href="route('signalements.index')" icon="clipboard-list" :active="request()->routeIs('signalements.index', 'signalements.show')">Mes signalements</x-side-link>
            @if(Route::has('signalements.create'))
                <x-side-link :href="route('signalements.create')" icon="plus" :active="request()->routeIs('signalements.create')">Nouveau signalement</x-side-link>
            @endif
        @endif

        <p class="side-title">Explorer</p>
        <x-side-link :href="route('signalements.publications')" icon="users" :active="request()->routeIs('signalements.publications')">Fil Citoyen</x-side-link>
        <x-side-link :href="route('carte')" icon="map" :active="request()->routeIs('carte')">Carte</x-side-link>
        <x-side-link :href="route('notifications.index')" icon="bell" :active="request()->routeIs('notifications.index')" :count="$unread->count()">Notifications</x-side-link>
        <x-side-link :href="route('profile.edit')" icon="user" :active="request()->routeIs('profile.*')">Mon profil</x-side-link>
    </nav>

    <div class="side-user">
        <span class="avatar" aria-hidden="true">
            @if($user->photo) <img src="{{ asset('storage/' . $user->photo) }}" alt=""> @else {{ $initials }} @endif
        </span>
        <div style="min-width:0">
            <div class="side-user__name" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $user->name }}</div>
            <div class="side-user__role">{{ $isAdmin ? 'Administrateur' : 'Citoyen' }}</div>
        </div>
    </div>
</aside>
