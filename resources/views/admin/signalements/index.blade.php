{{-- TOUS LES SIGNALEMENTS (admin) : tableau avec recherche et filtre par statut.
     Variable envoyée par AdminController@index : $signalements (paginée, 10 par page) --}}
<x-app-layout>
    <x-slot name="header"><h2>Tous les signalements</h2></x-slot>

    @php
        $statuts = ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'resolu' => 'Résolu', 'rejete' => 'Rejeté'];
        $total = method_exists($signalements, 'total') ? $signalements->total() : $signalements->count();
    @endphp

    <div class="page-wrap" style="margin-top:18px">
        <div class="page-head">
            <div>
                <p style="margin:0">{{ $total }} signalement{{ $total > 1 ? 's' : '' }} au total. Cliquez sur « Voir » pour traiter l'un d'eux.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="sc-btn sc-btn--ghost"><x-icon name="arrow-left" :size="18" /> Retour au tableau de bord</a>
        </div>

        <section class="panel">
            <div class="toolbar">
                <label class="search">
                    <span class="sr-only">Rechercher dans cette page</span>
                    <x-icon name="search" :size="18" />
                    <input type="search" id="recherche" class="sc-input" placeholder="Rechercher un titre, une catégorie…" autocomplete="off">
                </label>
                <div class="filters" id="filtres" role="group" aria-label="Filtrer par statut">
                    <button type="button" class="filter" data-statut="tous" aria-pressed="true"><span class="filter__dot" style="--dot:#1a7f8e"></span>Tous</button>
                    @foreach($statuts as $cle => $libelle)
                        <button type="button" class="filter" data-statut="{{ $cle }}" aria-pressed="false"><span class="filter__dot" style="--dot:var(--st-{{ $cle }})"></span>{{ $libelle }}</button>
                    @endforeach
                </div>
            </div>

            <table class="dt">
                <thead>
                    <tr><th>ID</th><th>Titre</th><th>Catégorie</th><th>Date</th><th>Statut</th><th class="right">Action</th></tr>
                </thead>
                <tbody id="lignes">
                    @forelse($signalements as $s)
                        <tr data-statut="{{ $s->statut }}" data-texte="{{ \Illuminate\Support\Str::lower($s->titre . ' ' . ($s->categorie->nom ?? '') . ' ' . $s->adresse) }}">
                            <td data-label="ID" class="id">#{{ $s->id }}</td>
                            <td data-label="Titre">
                                <span class="title">{{ $s->titre }}</span>
                                @if($s->adresse)<span class="sub">{{ \Illuminate\Support\Str::limit($s->adresse, 60) }}</span>@endif
                            </td>
                            <td data-label="Catégorie">{{ $s->categorie->nom ?? 'N/A' }}</td>
                            <td data-label="Date">{{ $s->created_at->format('d/m/Y') }}</td>
                            <td data-label="Statut"><x-status-badge :statut="$s->statut" /></td>
                            <td data-label="Action" class="right">
                                <a href="{{ route('admin.show', $s->id) }}" class="sc-btn sc-btn--soft sc-btn--sm" aria-label="Voir le signalement n°{{ $s->id }}">Voir <x-icon name="arrow-right" :size="15" /></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><span class="empty__ico"><x-icon name="inbox" :size="28" /></span><h3>Aucun signalement</h3><p>Les signalements des citoyens apparaîtront ici.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Affiché par le JavaScript quand la recherche ou le filtre ne donne rien --}}
            <div class="empty" id="aucun" hidden>
                <span class="empty__ico"><x-icon name="search" :size="28" /></span>
                <h3>Aucun résultat</h3><p>Essayez un autre mot ou un autre statut.</p>
            </div>

            <div class="table-foot">
                <span id="compteur" aria-live="polite"></span>
                @if(method_exists($signalements, 'links')){{ $signalements->links() }}@endif
            </div>
        </section>
    </div>

    @push('scripts')
    <script>
    /* Recherche + filtre : on cache / montre les lignes de la page affichée (aucun appel serveur) */
    (function () {
        var lignes = Array.prototype.slice.call(document.querySelectorAll('#lignes tr[data-statut]'));
        var champ = document.getElementById('recherche');
        var boutons = document.querySelectorAll('#filtres [data-statut]');
        var aucun = document.getElementById('aucun');
        var compteur = document.getElementById('compteur');
        var statut = 'tous';

        function appliquer() {
            var mot = champ.value.trim().toLowerCase(), n = 0;
            lignes.forEach(function (tr) {
                var ok = (statut === 'tous' || tr.dataset.statut === statut) && tr.dataset.texte.indexOf(mot) !== -1;
                tr.hidden = !ok; if (ok) n++;
            });
            aucun.hidden = !(lignes.length && n === 0);
            compteur.textContent = lignes.length ? n + ' sur ' + lignes.length + ' affiché(s) sur cette page' : '';
        }
        boutons.forEach(function (b) {
            b.addEventListener('click', function () {
                statut = b.dataset.statut;
                boutons.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
                appliquer();
            });
        });
        champ.addEventListener('input', appliquer);
        appliquer();
    })();
    </script>
    @endpush
</x-app-layout>
