{{-- TABLEAU DE BORD ADMIN : chiffres clés, répartition, graphique par catégorie, carte globale.
     Variables envoyées par AdminController@dashboard :
     $total, $enAttente, $enCours, $resolus, $rejetes, $labels, $data, $pins, $sansLocalisation --}}
<x-app-layout>
    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush

    <x-slot name="header"><h2>Tableau de bord Admin</h2></x-slot>

    @php
        // Petit calcul de pourcentage (évite la division par zéro)
        $pct = fn ($n) => $total > 0 ? round($n / $total * 100, 1) : 0;
        $tauxResolution = $total > 0 ? round($resolus / $total * 100) : 0;
        $couleursCategories = ['#0b3b43', '#1a7f8e', '#e3a33b', '#2e6be6', '#1e9e62', '#d5424a', '#7c5cbf', '#8a9a9d'];
        $labelsListe = collect($labels)->values()->all();
        $dataListe = collect($data)->values()->all();
        $totalCategories = array_sum($dataListe);
    @endphp

    <div class="page-wrap" style="margin-top:18px">

        {{-- ===== Chiffres clés ===== --}}
        <section class="kpis" aria-label="Chiffres clés">
            <div class="kpi sc-card" style="--k:var(--brand-600)">
                <div class="kpi__label"><span class="kpi__dot"></span> Total</div>
                <div class="kpi__num" data-count="{{ $total }}">{{ $total }}</div>
                <div class="kpi__sub">signalements reçus</div>
            </div>
            <div class="kpi sc-card" style="--k:var(--st-en_attente)">
                <div class="kpi__label"><span class="kpi__dot"></span> En attente</div>
                <div class="kpi__num" data-count="{{ $enAttente }}">{{ $enAttente }}</div>
                <div class="kpi__sub">{{ $pct($enAttente) }} % du total</div>
            </div>
            <div class="kpi sc-card" style="--k:var(--st-en_cours)">
                <div class="kpi__label"><span class="kpi__dot"></span> En cours</div>
                <div class="kpi__num" data-count="{{ $enCours }}">{{ $enCours }}</div>
                <div class="kpi__sub">{{ $pct($enCours) }} % du total</div>
            </div>
            <div class="kpi sc-card" style="--k:var(--st-resolu)">
                <div class="kpi__label"><span class="kpi__dot"></span> Résolus</div>
                <div class="kpi__num" data-count="{{ $resolus }}">{{ $resolus }}</div>
                <div class="kpi__sub">taux de résolution : {{ $tauxResolution }} %</div>
            </div>
            <div class="kpi sc-card" style="--k:var(--st-rejete)">
                <div class="kpi__label"><span class="kpi__dot"></span> Rejetés</div>
                <div class="kpi__num" data-count="{{ $rejetes }}">{{ $rejetes }}</div>
                <div class="kpi__sub">{{ $pct($rejetes) }} % du total</div>
            </div>
        </section>

        <div class="grid-2">
            <div class="stack-gap">
                {{-- ===== Répartition par statut ===== --}}
                <section class="panel">
                    <div class="panel__head"><h2><x-icon name="activity" /> Répartition par statut</h2>
                        <a href="{{ route('admin.signalements') }}" class="sc-btn sc-btn--soft sc-btn--sm">Voir tous les signalements <x-icon name="arrow-right" :size="16" /></a>
                    </div>
                    <div class="panel__body">
                        @if($total > 0)
                            <div class="stackbar" role="img" aria-label="Répartition des statuts">
                                <span style="width:{{ $pct($enAttente) }}%;background:var(--st-en_attente)"></span>
                                <span style="width:{{ $pct($enCours) }}%;background:var(--st-en_cours)"></span>
                                <span style="width:{{ $pct($resolus) }}%;background:var(--st-resolu)"></span>
                                <span style="width:{{ $pct($rejetes) }}%;background:var(--st-rejete)"></span>
                            </div>
                            <div class="stackbar-legend">
                                <span><i style="background:var(--st-en_attente)"></i><strong>{{ $enAttente }}</strong> en attente</span>
                                <span><i style="background:var(--st-en_cours)"></i><strong>{{ $enCours }}</strong> en cours</span>
                                <span><i style="background:var(--st-resolu)"></i><strong>{{ $resolus }}</strong> résolus</span>
                                <span><i style="background:var(--st-rejete)"></i><strong>{{ $rejetes }}</strong> rejetés</span>
                            </div>
                        @else
                            <div class="empty"><span class="empty__ico"><x-icon name="inbox" :size="28" /></span><h3>Aucun signalement pour le moment</h3><p>Les statistiques apparaîtront dès le premier signalement.</p></div>
                        @endif
                    </div>
                </section>

                {{-- ===== Carte globale ===== --}}
                <section class="panel">
                    <div class="panel__head">
                        <h2><x-icon name="map" /> Carte globale</h2>
                        <span class="map-count" id="map-compteur" aria-live="polite"></span>
                    </div>
                    <div class="toolbar" style="padding-block:12px">
                        <div class="filters" id="map-filtres" role="group" aria-label="Afficher les statuts">
                            @foreach (['en_attente' => ['En attente', 'var(--st-en_attente)'], 'en_cours' => ['En cours', 'var(--st-en_cours)'], 'resolu' => ['Résolu', 'var(--st-resolu)'], 'rejete' => ['Rejeté', 'var(--st-rejete)']] as $cle => [$libelle, $couleur])
                                <button type="button" class="filter" data-statut="{{ $cle }}" aria-pressed="true">
                                    <span class="filter__dot" style="--dot:{{ $couleur }}"></span>{{ $libelle }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="dash-map"><div id="map-global" role="application" aria-label="Carte globale des signalements"></div></div>
                    @if ($sansLocalisation > 0)
                        <p class="table-foot" style="border-top:1px solid var(--line)">{{ $sansLocalisation }} signalement(s) sans position n'apparaissent pas sur la carte.</p>
                    @endif
                </section>
            </div>

            {{-- ===== Graphique par catégorie ===== --}}
            <div class="stack-gap">
                <section class="panel">
                    <div class="panel__head"><h2><x-icon name="tag" /> Par catégorie</h2></div>
                    <div class="panel__body">
                        @if($totalCategories > 0)
                            <div class="chart-box"><canvas id="myChart" aria-label="Répartition des signalements par catégorie" role="img"></canvas></div>
                            <ul class="chart-legend" style="padding:0">
                                @foreach($labelsListe as $i => $label)
                                    <li><span><i style="background:{{ $couleursCategories[$i % count($couleursCategories)] }}"></i>{{ $label }}</span><strong>{{ $dataListe[$i] }}</strong></li>
                                @endforeach
                            </ul>
                        @else
                            <div class="empty"><span class="empty__ico"><x-icon name="tag" :size="28" /></span><h3>Pas encore de données</h3><p>Le graphique s'affichera avec les premiers signalements.</p></div>
                        @endif
                    </div>
                </section>

                <section class="panel">
                    <div class="panel__head"><h2><x-icon name="zap" /> Accès rapides</h2></div>
                    <div class="panel__body" style="display:grid;gap:10px">
                        <a href="{{ route('admin.signalements') }}" class="sc-btn sc-btn--primary"><x-icon name="clipboard-list" :size="18" /> Tous les signalements</a>
                        @if(Route::has('admin.users.index'))<a href="{{ route('admin.users.index') }}" class="sc-btn sc-btn--ghost"><x-icon name="users" :size="18" /> Utilisateurs</a>@endif
                        @if(Route::has('admin.categories.index'))<a href="{{ route('admin.categories.index') }}" class="sc-btn sc-btn--ghost"><x-icon name="tag" :size="18" /> Catégories</a>@endif
                        @if(Route::has('admin.logs.index'))<a href="{{ route('admin.logs.index') }}" class="sc-btn sc-btn--ghost"><x-icon name="activity" :size="18" /> Journal d'activité</a>@endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
    <script>
    /* ---------- Compteurs animés ---------- */
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var cible = parseInt(el.getAttribute('data-count'), 10) || 0, debut = null;
        if (cible === 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        function pas(ts) {
            if (!debut) debut = ts;
            var p = Math.min((ts - debut) / 1000, 1);
            el.textContent = Math.round(cible * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(pas);
        }
        requestAnimationFrame(pas);
    });

    /* ---------- Graphique par catégorie (Chart.js) ---------- */
    (function () {
        var canvas = document.getElementById('myChart');
        if (!canvas || typeof Chart === 'undefined') { return; }
        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: @json($labelsListe),
                datasets: [{
                    data: @json($dataListe),
                    backgroundColor: @json($couleursCategories),
                    borderColor: '#ffffff', borderWidth: 3, hoverOffset: 8
                }]
            },
            options: { cutout: '62%', plugins: { legend: { display: false } } }
        });
    })();

    /* ---------- Carte globale (Leaflet) ---------- */
    (function () {
        var pins = @json($pins);
        var conteneur = document.getElementById('map-global');
        if (typeof L === 'undefined') {
            conteneur.innerHTML = '<div style="padding:24px;color:var(--muted)">La carte n\'a pas pu être chargée (connexion à unpkg.com impossible).</div>';
            return;
        }
        var COULEURS = { en_attente: '#e9a81c', en_cours: '#2e6be6', resolu: '#1e9e62', rejete: '#d5424a' };
        var LIBELLES = { en_attente: 'En attente', en_cours: 'En cours', resolu: 'Résolu', rejete: 'Rejeté' };

        var map = L.map('map-global').setView([33.5731, -7.5898], 11);   // Casablanca par défaut
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        function icone(statut) {
            return L.divIcon({ className: 'pin-wrap', html: '<span class="pin pin--' + statut + '"></span>',
                iconSize: [34, 40], iconAnchor: [17, 37], popupAnchor: [0, -34] });
        }

        // Le contenu du popup est construit avec le DOM (textContent) : aucune injection HTML possible
        function el(tag, texte, classe) {
            var e = document.createElement(tag);
            if (texte !== undefined && texte !== null) { e.textContent = texte; }
            if (classe) { e.className = classe; }
            return e;
        }
        function ligne(parent, label, valeur) {
            if (!valeur) { return; }
            var p = el('div');
            p.appendChild(el('strong', label + ' : '));
            p.appendChild(document.createTextNode(valeur));
            parent.appendChild(p);
        }
        function popup(s) {
            var racine = el('div');
            var barre = el('div', null, 'popup__bar'); barre.style.setProperty('--c', COULEURS[s.statut] || '#136470');
            racine.appendChild(barre);
            var box = el('div', null, 'popup');
            box.appendChild(el('span', LIBELLES[s.statut] || s.statut, 'sc-badge sc-badge--' + s.statut));
            box.appendChild(el('h3', '#' + s.id + ' · ' + s.titre, 'popup__title'));
            if (s.photo) {
                var img = el('img'); img.src = s.photo; img.alt = 'Photo du signalement';
                img.style.cssText = 'width:100%;max-height:130px;object-fit:cover;border-radius:10px;margin:0 0 8px';
                img.onerror = function () { img.remove(); };
                box.appendChild(img);
            }
            var meta = el('div', null, 'popup__meta');
            var c = s.citoyen || {};
            var cit = el('div'); cit.style.cssText = 'background:var(--sand-100);border-radius:10px;padding:8px 10px;margin-bottom:6px';
            cit.appendChild(el('div', 'Citoyen', 'sc-label'));
            if (c.url) { var a = el('a', c.nom); a.href = c.url; a.style.fontWeight = '700'; cit.appendChild(a); }
            else { cit.appendChild(el('strong', c.nom)); }
            ligne(cit, 'E-mail', c.email); ligne(cit, 'Tél.', c.telephone);
            meta.appendChild(cit);
            ligne(meta, 'Catégorie', s.categorie); ligne(meta, 'Adresse', s.adresse); ligne(meta, 'Date', s.date);
            box.appendChild(meta);
            var lien = el('a', 'Voir le détail / traiter', 'sc-btn sc-btn--primary sc-btn--sm'); lien.href = s.url;
            box.appendChild(lien);
            racine.appendChild(box);
            return racine;
        }

        // Un groupe de repères par statut, pour pouvoir les afficher / masquer
        var groupes = {};
        Object.keys(COULEURS).forEach(function (st) { groupes[st] = L.layerGroup().addTo(map); });
        var points = [];
        pins.forEach(function (s) {
            var m = L.marker([s.lat, s.lng], { icon: icone(s.statut), title: s.titre });
            m.bindPopup(function () { return popup(s); }, { className: 'sc-popup', maxWidth: 300 });
            (groupes[s.statut] || groupes.en_attente).addLayer(m);
            points.push([s.lat, s.lng]);
        });
        if (points.length === 1) { map.setView(points[0], 15); }
        else if (points.length > 1) { map.fitBounds(points, { padding: [40, 40], maxZoom: 16 }); }

        var compteur = document.getElementById('map-compteur');
        function majCompteur() {
            var visibles = Object.keys(groupes).reduce(function (n, st) {
                return n + (map.hasLayer(groupes[st]) ? groupes[st].getLayers().length : 0);
            }, 0);
            compteur.textContent = visibles + ' / ' + pins.length + ' affiché(s)';
        }
        majCompteur();

        document.querySelectorAll('#map-filtres [data-statut]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var g = groupes[btn.dataset.statut];
                var actif = btn.getAttribute('aria-pressed') === 'true';
                if (actif) { map.removeLayer(g); } else { map.addLayer(g); }
                btn.setAttribute('aria-pressed', actif ? 'false' : 'true');
                majCompteur();
            });
        });
        setTimeout(function () { map.invalidateSize(); }, 250);
    })();
    </script>
    @endpush
</x-app-layout>
