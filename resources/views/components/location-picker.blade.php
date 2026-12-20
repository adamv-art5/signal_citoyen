@props([
    'latitude' => null,
    'longitude' => null,
    'addressInput' => null,
    'height' => '360px',
    'center' => [33.5731, -7.5898],
])

@php
    $lat = old('latitude', $latitude);
    $lng = old('longitude', $longitude);
@endphp

<div class="picker"
     data-location-picker
     data-lat="{{ $lat }}" data-lng="{{ $lng }}"
     data-center='@json($center)'
     @if($addressInput) data-address-input="{{ $addressInput }}" @endif>

    <div class="picker__head">
        <p class="picker__hint"><x-icon name="map-pin" :size="18" style="color:var(--brand-600)" /> Cliquez sur la carte pour placer le problème (le repère est déplaçable).</p>
        <button type="button" class="sc-btn sc-btn--soft sc-btn--sm" data-picker-locate>
            <x-icon name="locate" :size="16" /> Ma position
        </button>
    </div>

    <div class="picker__map" data-picker-map style="height: {{ $height }}"></div>

    <div class="picker__coords">
        <div>
            <label class="sc-label" for="latitude">Latitude</label>
            <input class="sc-input" type="text" inputmode="decimal" id="latitude" name="latitude" value="{{ $lat }}" placeholder="ex. 33.5731" autocomplete="off" data-picker-lat>
            <x-input-error :messages="$errors->get('latitude')" />
        </div>
        <div>
            <label class="sc-label" for="longitude">Longitude</label>
            <input class="sc-input" type="text" inputmode="decimal" id="longitude" name="longitude" value="{{ $lng }}" placeholder="ex. -7.5898" autocomplete="off" data-picker-lng>
            <x-input-error :messages="$errors->get('longitude')" />
        </div>
    </div>

    <p class="picker__msg" data-picker-msg role="status" aria-live="polite"></p>
</div>

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
      'use strict';

      document.querySelectorAll('[data-location-picker]').forEach(function (root) {
        var mapEl = root.querySelector('[data-picker-map]');
        var latInput = root.querySelector('[data-picker-lat]');
        var lngInput = root.querySelector('[data-picker-lng]');
        var msg = root.querySelector('[data-picker-msg]');
        var locateBtn = root.querySelector('[data-picker-locate]');
        var addressInput = root.dataset.addressInput ? document.getElementById(root.dataset.addressInput) : null;
        var center = JSON.parse(root.dataset.center);

        var startLat = parseFloat(root.dataset.lat);
        var startLng = parseFloat(root.dataset.lng);
        var hasStart = !isNaN(startLat) && !isNaN(startLng);

        var map = L.map(mapEl, { scrollWheelZoom: false })
                   .setView(hasStart ? [startLat, startLng] : center, hasStart ? 16 : 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        var icon = L.divIcon({
          className: 'pin-wrap',
          html: '<span class="pin pin--en_cours pin--drop" style="--pin:#136470"></span>',
          iconSize: [34, 40], iconAnchor: [17, 37]
        });
        var marker = null;
        var lastAuto = '';

        function say(text, type) {
          msg.textContent = text || '';
          msg.className = 'picker__msg' + (type ? ' is-' + type : '');
        }

        function place(lat, lng, options) {
          options = options || {};
          if (!marker) {
            marker = L.marker([lat, lng], { icon: icon, draggable: true, title: 'Position du signalement' }).addTo(map);
            marker.on('dragend', function () {
              var p = marker.getLatLng();
              place(p.lat, p.lng);
            });
          } else {
            marker.setLatLng([lat, lng]);
          }
          latInput.value = lat.toFixed(7);
          lngInput.value = lng.toFixed(7);
          if (options.fly) map.flyTo([lat, lng], Math.max(map.getZoom(), 16), { duration: .8 });
          say('Position enregistrée : ' + lat.toFixed(5) + ', ' + lng.toFixed(5), 'ok');
          if (!options.silent) reverseGeocode(lat, lng);
        }

        map.on('click', function (e) { place(e.latlng.lat, e.latlng.lng); });

        function fromInputs() {
          var lat = parseFloat(String(latInput.value).replace(',', '.'));
          var lng = parseFloat(String(lngInput.value).replace(',', '.'));
          if (isNaN(lat) || isNaN(lng)) return;
          if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
            say('Coordonnées invalides : latitude entre -90 et 90, longitude entre -180 et 180.', 'err');
            return;
          }
          place(lat, lng, { fly: true });
        }
        latInput.addEventListener('change', fromInputs);
        lngInput.addEventListener('change', fromInputs);

        locateBtn.addEventListener('click', function () {
          if (!('geolocation' in navigator)) { say('La géolocalisation n\'est pas disponible sur ce navigateur.', 'err'); return; }
          locateBtn.classList.add('is-loading'); locateBtn.disabled = true;
          navigator.geolocation.getCurrentPosition(function (pos) {
            place(pos.coords.latitude, pos.coords.longitude, { fly: true });
            locateBtn.classList.remove('is-loading'); locateBtn.disabled = false;
          }, function (err) {
            say(err.code === 1 ? 'Autorisation refusée : activez la localisation ou cliquez sur la carte.' : 'Position introuvable : cliquez sur la carte.', 'err');
            locateBtn.classList.remove('is-loading'); locateBtn.disabled = false;
          }, { enableHighAccuracy: true, timeout: 10000 });
        });

        function reverseGeocode(lat, lng) {
          if (!addressInput) return;
          if (addressInput.value && addressInput.value !== lastAuto) return;
          fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=fr&lat=' + lat + '&lon=' + lng)
            .then(function (r) { return r.json(); })
            .then(function (d) {
              if (d && d.display_name) {
                lastAuto = d.display_name.split(',').slice(0, 3).join(',').trim();
                addressInput.value = lastAuto;
              }
            })
            .catch(function () {  });
        }

        if (hasStart) place(startLat, startLng, { silent: true });

        setTimeout(function () { map.invalidateSize(); }, 250);
      });
    });
    </script>
@endonce
