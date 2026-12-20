{{-- DÉTAIL D'UN SIGNALEMENT (citoyen). Variable : $signalement --}}
<x-app-layout>
    @if ($signalement->aUneLocalisation())
        @push('head')
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
                  integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        @endpush
    @endif

    <x-slot name="header"><h2>Signalement #{{ $signalement->id }}</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px;max-width:900px">
        @if (session('status'))
            <div class="alert alert--ok" role="status"><x-icon name="check-circle" /> {{ session('status') }}</div>
        @endif

        <div class="page-head">
            <x-status-badge :statut="$signalement->statut" />
            <a href="{{ route('signalements.index') }}" class="sc-btn sc-btn--ghost"><x-icon name="arrow-left" :size="18" /> Retour</a>
        </div>

        <section class="panel">
            <div class="panel__body">
                <h1 class="detail-title">{{ $signalement->titre }}</h1>
                <p class="detail-desc">{{ $signalement->description }}</p>

                @if ($signalement->photo_path)
                    <img class="detail-photo" src="{{ route('image.show', $signalement->photo_path) }}" alt="Photo du signalement" loading="lazy">
                @endif

                <div class="meta-grid">
                    <div class="meta"><span class="meta__ico"><x-icon name="tag" :size="18" /></span><div><small>Catégorie</small><span>{{ $signalement->categorie->nom ?? 'N/A' }}</span></div></div>
                    <div class="meta"><span class="meta__ico"><x-icon name="calendar" :size="18" /></span><div><small>Date</small><span>{{ $signalement->created_at->format('d/m/Y à H:i') }}</span></div></div>
                    <div class="meta"><span class="meta__ico"><x-icon name="map-pin" :size="18" /></span><div><small>Adresse</small><span>{{ $signalement->adresse ?: 'Non précisée' }}</span></div></div>
                </div>

                @if ($signalement->piecesJointes->isNotEmpty())
                    <h3 style="margin-top:24px;font-size:16px">Photos supplémentaires</h3>
                    <div class="photos">
                        @foreach ($signalement->piecesJointes as $piece)
                            <a href="{{ Storage::disk('public')->url($piece->fichier_path) }}" target="_blank" rel="noopener">
                                <img src="{{ Storage::disk('public')->url($piece->fichier_path) }}" alt="Pièce jointe" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif

                <h3 style="margin-top:24px;font-size:16px">Localisation</h3>
                @if ($signalement->aUneLocalisation())
                    <div class="detail-map" id="map-show" role="application" aria-label="Position du signalement"></div>
                    <p class="hint">
                        {{ $signalement->latitude }}, {{ $signalement->longitude }} ·
                        <a target="_blank" rel="noopener" style="text-decoration:underline" href="https://www.openstreetmap.org/?mlat={{ $signalement->latitude }}&mlon={{ $signalement->longitude }}#map=17/{{ $signalement->latitude }}/{{ $signalement->longitude }}">Ouvrir dans OpenStreetMap</a>
                    </p>
                @else
                    <p class="hint">Non renseignée</p>
                @endif

                <div class="row-actions" style="justify-content:flex-start;margin-top:24px">
                    @can('update', $signalement)
                        <a href="{{ route('signalements.edit', $signalement) }}" class="sc-btn sc-btn--primary"><x-icon name="pencil" :size="18" /> Modifier</a>
                    @endcan
                    @can('delete', $signalement)
                        <form method="POST" action="{{ route('signalements.destroy', $signalement) }}" onsubmit="return confirm('Supprimer ce signalement ?');">
                            @csrf @method('DELETE')
                            <button class="sc-btn sc-btn--danger-soft"><x-icon name="trash" :size="18" /> Supprimer</button>
                        </form>
                    @endcan
                </div>
            </div>
        </section>

    
        @include('commentaires.section')
    </div>

    @if ($signalement->aUneLocalisation())
        @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof L === 'undefined') { return; }
            var point = [{{ (float) $signalement->latitude }}, {{ (float) $signalement->longitude }}];
            var map = L.map('map-show', { scrollWheelZoom: false }).setView(point, 16);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);
            L.marker(point, { icon: L.divIcon({ className: 'pin-wrap', html: '<span class="pin pin--{{ $signalement->statut }}"></span>', iconSize: [34, 40], iconAnchor: [17, 37] }) }).addTo(map);
            setTimeout(function () { map.invalidateSize(); }, 250);
        });
        </script>
        @endpush
    @endif
</x-app-layout>
