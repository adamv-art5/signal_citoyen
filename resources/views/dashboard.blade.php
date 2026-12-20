{{-- TABLEAU DE BORD (citoyen ; l'admin voit des raccourcis vers son espace).
     Variable envoyée par la route /dashboard : $signalements (les signalements du citoyen connecté) --}}
<x-app-layout>
    <x-slot name="header">
        <h2>Bonjour, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }} 👋</h2>
    </x-slot>

    @php
        $signalements = $signalements ?? collect();
        $estAdmin = auth()->user()->hasRole('admin');
        $compte = fn ($statut) => $signalements->where('statut', $statut)->count();
    @endphp

    <div class="welcome-band zellige" style="margin-top:18px">
        <h3>{{ $estAdmin ? 'Espace administrateur' : 'Votre quartier, en un coup d\'œil.' }}</h3>
        <p>{{ $estAdmin ? 'Suivez les signalements, la carte globale et les statistiques.' : 'Déposez un signalement, suivez son avancement ou explorez la carte de tous les problèmes de la ville.' }}</p>
    </div>

    <div class="quick-grid">
        @if ($estAdmin)
            <a href="{{ route('admin.dashboard') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--brand-800)"><x-icon name="layout-dashboard" :size="24" /></span>
                <h3>Tableau de bord admin</h3><p>Chiffres clés, graphique et carte globale.</p>
                <span class="quick__go">Ouvrir <x-icon name="arrow-right" :size="16" /></span>
            </a>
            <a href="{{ route('admin.signalements') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--st-en_cours)"><x-icon name="clipboard-list" :size="24" /></span>
                <h3>Tous les signalements</h3><p>Rechercher, filtrer et traiter.</p>
                <span class="quick__go">Ouvrir la liste <x-icon name="arrow-right" :size="16" /></span>
            </a>
            <a href="{{ route('carte') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--st-resolu)"><x-icon name="map" :size="24" /></span>
                <h3>Carte de la ville</h3><p>Tous les signalements, par statut et en couleur.</p>
                <span class="quick__go">Explorer <x-icon name="arrow-right" :size="16" /></span>
            </a>
        @else
            <a href="{{ route('signaler') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--brand-800)"><x-icon name="megaphone" :size="24" /></span>
                <h3>Signaler un problème</h3>
                <p>Décrivez-le et placez-le sur la carte.</p>
                <span class="quick__go">Commencer <x-icon name="arrow-right" :size="16" /></span>
            </a>
            <a href="{{ route('signalements.index') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--st-en_cours)"><x-icon name="clipboard-list" :size="24" /></span>
                <h3>Mes signalements</h3>
                <p>Retrouvez l'état de chacun de vos signalements.</p>
                <span class="quick__go">Ouvrir la liste <x-icon name="arrow-right" :size="16" /></span>
            </a>
            <a href="{{ route('carte') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--st-resolu)"><x-icon name="map" :size="24" /></span>
                <h3>Carte de la ville</h3>
                <p>Tous les signalements, par statut et en couleur.</p>
                <span class="quick__go">Explorer <x-icon name="arrow-right" :size="16" /></span>
            </a>
            <a href="{{ route('signalements.publications') }}" class="quick sc-card sc-card--hover">
                <span class="quick__ico" style="background:var(--brand-700)"><x-icon name="users" :size="24" /></span>
                <h3>Fil Citoyen</h3>
                <p>Voyez les signalements des habitants et commentez.</p>
                <span class="quick__go">Voir le fil <x-icon name="arrow-right" :size="16" /></span>
            </a>
        @endif
    </div>

    @unless ($estAdmin)
        {{-- Petits chiffres personnels --}}
        <div class="mini-stats">
            <div class="mini-stat sc-card"><b>{{ $signalements->count() }}</b><span>signalement{{ $signalements->count() > 1 ? 's' : '' }}</span></div>
            <div class="mini-stat sc-card"><b style="color:#7a5200">{{ $compte('en_attente') }}</b><span>en attente</span></div>
            <div class="mini-stat sc-card"><b style="color:#1b47a8">{{ $compte('en_cours') }}</b><span>en cours</span></div>
            <div class="mini-stat sc-card"><b style="color:#12663f">{{ $compte('resolu') }}</b><span>résolu{{ $compte('resolu') > 1 ? 's' : '' }}</span></div>
        </div>

        <div class="page-wrap" style="margin-top:20px;max-width:none">
            <section class="panel">
                <div class="panel__head">
                    <h2><x-icon name="history" /> Mes derniers signalements</h2>
                    <a href="{{ route('signalements.create') }}" class="sc-btn sc-btn--primary sc-btn--sm"><x-icon name="plus" :size="16" /> Ajouter</a>
                </div>

                @if ($signalements->isEmpty())
                    <div class="empty">
                        <span class="empty__ico"><x-icon name="megaphone" :size="28" /></span>
                        <h3>Vous n'avez encore aucun signalement</h3>
                        <p>Un nid-de-poule, un lampadaire en panne ? Dites-le à la ville.</p>
                    </div>
                @else
                    <ul class="mine-list">
                        @foreach ($signalements->take(5) as $s)
                            <li class="mine-item">
                                <div style="min-width:0">
                                    <a class="title" href="{{ route('signalements.show', $s->id) }}">#{{ $s->id }} · {{ $s->titre }}</a>
                                    <div class="sub">
                                        <span>{{ $s->categorie->nom ?? 'Sans catégorie' }}</span>
                                        <span>{{ $s->created_at->format('d/m/Y') }}</span>
                                        <x-status-badge :statut="$s->statut" />
                                    </div>
                                </div>
                                <a href="{{ route('signalements.show', $s->id) }}" class="sc-btn sc-btn--soft sc-btn--sm">Voir <x-icon name="arrow-right" :size="15" /></a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="table-foot"><span></span><a href="{{ route('signalements.index') }}" class="link-btn">Voir tous mes signalements</a></div>
                @endif
            </section>
        </div>
    @endunless
</x-app-layout>
