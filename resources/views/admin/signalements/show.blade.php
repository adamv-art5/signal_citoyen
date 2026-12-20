{{-- DÉTAIL D'UN SIGNALEMENT (admin) : informations, carte, changement de statut, historique.
     Variable envoyée par AdminController@show : $signalement --}}
<x-app-layout>
    @if($signalement->aUneLocalisation())
        @push('head')
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
                  integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        @endpush
    @endif

    <x-slot name="header"><h2>Signalement #{{ $signalement->id }}</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px">
        <div class="page-head">
            <div><x-status-badge :statut="$signalement->statut" /></div>
            <a href="{{ route('admin.signalements') }}" class="sc-btn sc-btn--ghost"><x-icon name="arrow-left" :size="18" /> Retour à la liste</a>
        </div>

        <div class="grid-2">
            {{-- ===== Colonne principale ===== --}}
            <div class="stack-gap">
                <section class="panel">
                    <div class="panel__body">
                        <h1 class="detail-title">{{ $signalement->titre }}</h1>
                        <p class="detail-desc">{{ $signalement->description }}</p>

                        @if($signalement->photo_path)
                            <img class="detail-photo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($signalement->photo_path) }}" alt="Photo jointe au signalement" loading="lazy" onerror="this.remove()">
                        @endif

                        <div class="meta-grid">
                            <div class="meta"><span class="meta__ico"><x-icon name="tag" :size="18" /></span><div><small>Catégorie</small><span>{{ $signalement->categorie->nom ?? 'N/A' }}</span></div></div>
                            <div class="meta"><span class="meta__ico"><x-icon name="calendar" :size="18" /></span><div><small>Date</small><span>{{ $signalement->created_at->format('d/m/Y à H:i') }}</span></div></div>
                            <div class="meta"><span class="meta__ico"><x-icon name="map-pin" :size="18" /></span><div><small>Adresse</small><span>{{ $signalement->adresse ?: 'Non précisée' }}</span></div></div>
                            <div class="meta"><span class="meta__ico"><x-icon name="user" :size="18" /></span><div><small>Citoyen</small>
                                <span>
                                    @if($signalement->user)
                                        <a href="{{ route('admin.users.show', $signalement->user->id) }}" style="text-decoration:underline;text-underline-offset:3px">{{ $signalement->user->name }}</a>
                                    @else Utilisateur supprimé @endif
                                </span></div></div>
                        </div>

                        @if($signalement->aUneLocalisation())
                            <div class="detail-map" id="detail-map" role="application" aria-label="Position du signalement sur la carte"></div>
                            <p class="hint">
                                Position : {{ $signalement->latitude }}, {{ $signalement->longitude }} ·
                                <a href="https://www.openstreetmap.org/?mlat={{ $signalement->latitude }}&mlon={{ $signalement->longitude }}#map=17/{{ $signalement->latitude }}/{{ $signalement->longitude }}" target="_blank" rel="noopener" style="text-decoration:underline">Ouvrir dans OpenStreetMap</a>
                            </p>
                        @endif
                    </div>
                </section>

                {{-- ===== Historique ===== --}}
                <section class="panel">
                    <div class="panel__head"><h2><x-icon name="history" /> Historique des changements</h2></div>
                    <div class="panel__body">
                        @if($signalement->historique->isEmpty())
                            <p style="color:var(--muted)">Aucun changement pour le moment.</p>
                        @else
                            <ol class="timeline">
                                @foreach($signalement->historique as $h)
                                    <li>
                                        <div class="timeline__when">{{ $h->created_at->format('d/m/Y à H:i') }}</div>
                                        <div style="margin-top:6px">
                                            <x-status-badge :statut="$h->ancien_statut" /> <span class="arrow">→</span> <x-status-badge :statut="$h->nouveau_statut" />
                                        </div>
                                        <div class="timeline__who">Par : {{ $h->user->name ?? 'Système' }}</div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </section>
            </div>

            {{-- ===== Colonne d'actions ===== --}}
            <div class="stack-gap">
                <section class="panel">
                    <div class="panel__head"><h2><x-icon name="wrench" /> Traiter ce signalement</h2></div>
                    <div class="panel__body">
                        <form action="{{ route('admin.updateStatut', $signalement->id) }}" method="POST">
                            @csrf
                            <label class="sc-label" for="statut">Changer le statut</label>
                            <select name="statut" id="statut" class="sc-select">
                                @foreach(['en_attente' => 'En attente', 'en_cours' => 'En cours', 'resolu' => 'Résolu', 'rejete' => 'Rejeté'] as $cle => $libelle)
                                    <option value="{{ $cle }}" @selected($signalement->statut === $cle)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="sc-btn sc-btn--primary" style="width:100%;margin-top:14px"><x-icon name="check-circle" :size="18" /> Enregistrer le statut</button>
                        </form>
                    </div>
                </section>

                <section class="panel danger-zone">
                    <div class="panel__head"><h2 style="color:#912a30"><x-icon name="alert" /> Zone sensible</h2></div>
                    <div class="panel__body">
                        <p style="color:var(--muted);font-size:14.5px">La suppression est définitive et efface aussi l'historique de ce signalement.</p>
                        <form action="{{ route('signalements.destroy', $signalement) }}" method="POST" style="margin-top:14px"
                              onsubmit="return confirm('Supprimer définitivement ce signalement ?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sc-btn sc-btn--danger" style="width:100%"><x-icon name="trash" :size="18" /> Supprimer ce signalement</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>

    @if($signalement->aUneLocalisation())
        @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
        (function () {
            if (typeof L === 'undefined') { return; }
            var pos = [{{ (float) $signalement->latitude }}, {{ (float) $signalement->longitude }}];
            var map = L.map('detail-map', { scrollWheelZoom: false }).setView(pos, 16);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);
            L.marker(pos, { icon: L.divIcon({ className: 'pin-wrap', html: '<span class="pin pin--{{ $signalement->statut }}"></span>', iconSize: [34, 40], iconAnchor: [17, 37] }) }).addTo(map);
            setTimeout(function () { map.invalidateSize(); }, 250);
        })();
        </script>
        @endpush
    @endif
</x-app-layout>
