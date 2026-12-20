@extends('layouts.public')

@section('title', 'Carte des signalements')
@section('description', 'Tous les signalements de la ville sur une carte interactive, avec leur statut en couleur.')
@section('hide_footer', '1')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
<div class="map-page">

    <div id="map" role="application" aria-label="Carte interactive des signalements"></div>

    <section class="map-toolbar sc-glass" aria-label="Filtres de la carte">
        <div class="map-toolbar__top">
            <h1><x-icon name="map-pin" style="color:var(--brand-600)" /> Carte des signalements</h1>
            <p class="map-count" id="mapCount" aria-live="polite">Chargement…</p>
        </div>
        <div class="filters" id="filters" role="group" aria-label="Filtrer par statut">
        </div>
    </section>

    <button type="button" class="sc-btn sc-btn--light locate-btn" id="locateBtn">
        <x-icon name="locate" /> <span>Ma position</span>
    </button>

    <div class="map-overlay" id="stateLoading" role="status">
        <div class="state-card sc-glass">
            <div class="spinner" aria-hidden="true"></div>
            <h2 style="margin-top:16px">Chargement de la carte</h2>
            <div class="skeleton-lines" aria-hidden="true"><div class="skeleton"></div><div class="skeleton" style="width:70%;margin-inline:auto"></div></div>
        </div>
    </div>

    <div class="map-overlay map-overlay--soft" id="stateEmpty" hidden>
        <div class="state-card sc-glass">
            <div class="state-card__ico"><x-icon name="map-pin" :size="28" /></div>
            <h2 id="emptyTitle">Aucun signalement ici</h2>
            <p id="emptyText">Il n'y a rien à afficher pour le moment.</p>
            <button type="button" class="sc-btn sc-btn--primary sc-btn--sm" id="emptyAction">Voir tous les signalements</button>
        </div>
    </div>

    <div class="map-overlay" id="stateError" hidden role="alert">
        <div class="state-card sc-glass">
            <div class="state-card__ico" style="background:#fbe3e4;color:var(--st-rejete)"><x-icon name="alert" :size="28" /></div>
            <h2>Impossible de charger la carte</h2>
            <p>Les signalements n'ont pas pu être récupérés. Vérifiez votre connexion puis réessayez.</p>
            <button type="button" class="sc-btn sc-btn--primary sc-btn--sm" id="retryBtn">Réessayer</button>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
  'use strict';

  var API_URL = @json(url('/api/signalements'));
  var DETAIL_URL = @json($detailUrl);
  var DEFAULT_CENTER = [33.5731, -7.5898];
  var DEFAULT_ZOOM = 12;

  var STATUTS = {
    en_attente: { label: 'En attente', color: '#e9a81c' },
    en_cours:   { label: 'En cours',   color: '#2e6be6' },
    resolu:     { label: 'Résolu',     color: '#1e9e62' },
    rejete:     { label: 'Rejeté',     color: '#d5424a' }
  };

  var $count = document.getElementById('mapCount');
  var $filters = document.getElementById('filters');
  var $loading = document.getElementById('stateLoading');
  var $empty = document.getElementById('stateEmpty');
  var $error = document.getElementById('stateError');
  var $locate = document.getElementById('locateBtn');
  var $toast = document.getElementById('toast');

  var map = L.map('map', { zoomControl: true }).setView(DEFAULT_CENTER, DEFAULT_ZOOM);
  map.zoomControl.setPosition('topright');

 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

  var layer = L.layerGroup().addTo(map);
  var items = [];
  var filtre = 'tous';


  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  function iconSvg(path) {
    return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
  }

  var toastTimer;
  function toast(message) {
    $toast.textContent = message;
    $toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { $toast.classList.remove('is-visible'); }, 4200);
  }

  function formatDate(iso) {
    if (!iso) return '';
    var d = new Date(iso);
    return isNaN(d) ? '' : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
  }


  function makeIcon(statut) {
    return L.divIcon({
      className: 'pin-wrap',
      html: '<span class="pin pin--' + statut + ' pin--drop"></span>',
      iconSize: [34, 40],
      iconAnchor: [17, 37],
      popupAnchor: [0, -34]
    });
  }

  function makePopup(s) {
    var st = STATUTS[s.statut] || { label: s.statut, color: '#136470' };

    var root = el('div');
    var bar = el('div', 'popup__bar');
    bar.style.setProperty('--c', st.color);
    root.appendChild(bar);

    var body = el('div', 'popup');
    var badge = el('span', 'sc-badge sc-badge--' + s.statut, st.label);
    body.appendChild(badge);
    body.appendChild(el('h3', 'popup__title', s.titre));

    var meta = el('div', 'popup__meta');
    if (s.categorie) {
      var cat = el('span');
      cat.innerHTML = iconSvg('<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>');
      cat.appendChild(document.createTextNode(s.categorie));
      meta.appendChild(cat);
    }
    if (s.adresse) {
      var adr = el('span');
      adr.innerHTML = iconSvg('<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>');
      adr.appendChild(document.createTextNode(s.adresse));
      meta.appendChild(adr);
    }
    var date = formatDate(s.date);
    if (date) {
      var d = el('span');
      d.innerHTML = iconSvg('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>');
      d.appendChild(document.createTextNode('Signalé le ' + date));
      meta.appendChild(d);
    }
    body.appendChild(meta);

    var link = el('a', 'sc-btn sc-btn--primary sc-btn--sm', 'Voir les détails');
    link.href = DETAIL_URL + '/' + encodeURIComponent(s.id);
    body.appendChild(link);

    root.appendChild(body);
    return root;
  }


  function counts() {
    var c = { tous: items.length, en_attente: 0, en_cours: 0, resolu: 0, rejete: 0 };
    items.forEach(function (it) { if (c[it.data.statut] !== undefined) c[it.data.statut]++; });
    return c;
  }

  function buildFilters() {
    var c = counts();
    $filters.innerHTML = '';
    var defs = [['tous', 'Tous', '#1a7f8e']].concat(Object.keys(STATUTS).map(function (k) { return [k, STATUTS[k].label, STATUTS[k].color]; }));
    defs.forEach(function (def) {
      var btn = el('button', 'filter');
      btn.type = 'button';
      btn.setAttribute('data-filtre', def[0]);
      btn.setAttribute('aria-pressed', def[0] === filtre ? 'true' : 'false');
      var dot = el('span', 'filter__dot'); dot.style.setProperty('--dot', def[2]); dot.setAttribute('aria-hidden', 'true');
      btn.appendChild(dot);
      btn.appendChild(el('span', '', def[1]));
      btn.appendChild(el('span', 'filter__n', String(c[def[0]])));
      btn.addEventListener('click', function () { setFiltre(def[0]); });
      $filters.appendChild(btn);
    });
  }

  function setFiltre(f) {
    filtre = f;
    Array.prototype.forEach.call($filters.children, function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-filtre') === f ? 'true' : 'false');
    });
    render(true);
  }

  function render(recentrer) {
    layer.clearLayers();
    var visibles = items.filter(function (it) { return filtre === 'tous' || it.data.statut === filtre; });
    visibles.forEach(function (it) { layer.addLayer(it.marker); });

    $count.textContent = visibles.length + (visibles.length > 1 ? ' signalements affichés' : ' signalement affiché');

    if (visibles.length === 0) {
      var aucun = items.length === 0;
      document.getElementById('emptyTitle').textContent = aucun ? 'Aucun signalement pour le moment' : 'Aucun signalement ' + STATUTS[filtre].label.toLowerCase();
      document.getElementById('emptyText').textContent = aucun ? 'Dès qu\'un habitant signalera un problème avec sa position, il apparaîtra ici.' : 'Aucun problème ne correspond à ce filtre.';
      var action = document.getElementById('emptyAction');
      action.hidden = aucun;
      $empty.hidden = false;
    } else {
      $empty.hidden = true;
    }

    if (recentrer && visibles.length) {
      var bounds = L.latLngBounds(visibles.map(function (it) { return it.marker.getLatLng(); }));
      map.flyToBounds(bounds, { padding: [90, 90], maxZoom: 16, duration: .8 });
    }
  }

  document.getElementById('emptyAction').addEventListener('click', function () { setFiltre('tous'); });


  function charger() {
    $error.hidden = true;
    $loading.hidden = false;

    fetch(API_URL, { headers: { 'Accept': 'application/json' } })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(function (data) {
        items = data.map(function (s) {
          var marker = L.marker([s.latitude, s.longitude], {
            icon: makeIcon(s.statut),
            title: s.titre,
            keyboard: true
          });
          marker.bindPopup(makePopup(s), { className: 'sc-popup', maxWidth: 300, autoPanPadding: [30, 90] });
          return { data: s, marker: marker };
        });
        buildFilters();
        render(true);
        $loading.hidden = true;
      })
      .catch(function () {
        $loading.hidden = true;
        $error.hidden = false;
      });
  }
  document.getElementById('retryBtn').addEventListener('click', charger);

  var meMarker = null, meCircle = null;

  $locate.addEventListener('click', function () {
    if (!('geolocation' in navigator)) {
      toast('La géolocalisation n\'est pas disponible sur ce navigateur.');
      return;
    }
    $locate.classList.add('is-loading');
    $locate.disabled = true;

    navigator.geolocation.getCurrentPosition(function (pos) {
      var latlng = [pos.coords.latitude, pos.coords.longitude];
      if (meMarker) { map.removeLayer(meMarker); map.removeLayer(meCircle); }
      meCircle = L.circle(latlng, { radius: pos.coords.accuracy, color: '#2e6be6', weight: 1, fillOpacity: .08 }).addTo(map);
      meMarker = L.marker(latlng, {
        icon: L.divIcon({ className: 'pin-wrap', html: '<span class="me-dot"></span>', iconSize: [18, 18], iconAnchor: [9, 9] }),
        title: 'Votre position', keyboard: false, zIndexOffset: 1000
      }).addTo(map);
      map.flyTo(latlng, 15, { duration: 1 });
      toast('Position trouvée.');
      fin();
    }, function (err) {
      var messages = {
        1: 'Autorisation refusée. Activez la localisation dans votre navigateur pour utiliser ce bouton.',
        2: 'Votre position est introuvable pour le moment.',
        3: 'La recherche de position a pris trop de temps. Réessayez.'
      };
      toast(messages[err.code] || 'Impossible de récupérer votre position.');
      fin();
    }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 });

    function fin() { $locate.classList.remove('is-loading'); $locate.disabled = false; }
  });

  charger();
})();
</script>
@endpush
