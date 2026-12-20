@php $signalement = $signalement ?? null; @endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if ($signalement)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="titre" value="Titre" />
        <x-text-input id="titre" name="titre" type="text" class="mt-1 block w-full"
                      :value="old('titre', $signalement?->titre)" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('titre')" />
    </div>

    <div>
        <x-input-label for="description" value="Description" />
        <textarea id="description" name="description" rows="5" required
                  class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ old('description', $signalement?->description) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('description')" />
    </div>

    <div>
        <x-input-label for="categorie_id" value="Catégorie" />
        <select id="categorie_id" name="categorie_id" required
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            <option value="">-- Choisir une catégorie --</option>
            @foreach ($categories as $categorie)
                <option value="{{ $categorie->id }}" @selected(old('categorie_id', $signalement?->categorie_id) == $categorie->id)>
                    {{ $categorie->nom }}
                </option>
            @endforeach
        </select>
        <x-input-error class="mt-2" :messages="$errors->get('categorie_id')" />
    </div>

    <div>
        <x-input-label for="adresse" value="Adresse" />
        <x-text-input id="adresse" name="adresse" type="text" class="mt-1 block w-full"
                      :value="old('adresse', $signalement?->adresse)" required />
        <x-input-error class="mt-2" :messages="$errors->get('adresse')" />
    </div>

    <div>
        <x-input-label value="Localisation (optionnelle)" />
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Cliquez sur la carte pour indiquer où se trouve le problème (le repère est déplaçable), ou saisissez les coordonnées à la main. Un signalement localisé apparaît sur la carte des services.
        </p>

        <div class="mt-2">
            <button type="button" id="btn-ma-position"
                    class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-semibold text-gray-700 dark:text-gray-200 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-600">
                📍 Utiliser ma position
            </button>
            <span id="map-status" class="ml-2 text-xs text-gray-500 dark:text-gray-400"></span>
        </div>

        <div id="map-picker" class="mt-2 h-72 w-full rounded-md border border-gray-300 dark:border-gray-700" style="z-index:0"></div>

        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="latitude" value="Latitude" />
                <x-text-input id="latitude" name="latitude" type="text" inputmode="decimal" class="mt-1 block w-full"
                              :value="old('latitude', $signalement?->latitude)" placeholder="33.5731000" />
                <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
            </div>
            <div>
                <x-input-label for="longitude" value="Longitude" />
                <x-text-input id="longitude" name="longitude" type="text" inputmode="decimal" class="mt-1 block w-full"
                              :value="old('longitude', $signalement?->longitude)" placeholder="-7.5898000" />
                <x-input-error class="mt-2" :messages="$errors->get('longitude')" />
            </div>
        </div>
    </div>

    <div>
        <x-input-label for="photo" value="Photo principale (JPG ou PNG, 2 Mo max)" />

        @if ($signalement?->photo_path)
            <div class="mt-2">
                <img src="{{ route('image.show', $signalement->photo_path) }}" alt="Photo actuelle"
                     class="h-32 rounded-md object-cover">
                <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                    <input type="checkbox" name="supprimer_photo" value="1">
                    Supprimer la photo actuelle
                </label>
            </div>
        @endif

        <input id="photo" name="photo" type="file" accept="image/png,image/jpeg"
               class="mt-2 block w-full text-sm text-gray-700 dark:text-gray-300">
        <x-input-error class="mt-2" :messages="$errors->get('photo')" />
    </div>

    <div>
        <x-input-label for="pieces_jointes" value="Photos supplémentaires (5 max, JPG ou PNG, 2 Mo chacune)" />

        @if ($signalement && $signalement->piecesJointes->isNotEmpty())
            <div class="mt-2 flex flex-wrap gap-4">
                @foreach ($signalement->piecesJointes as $piece)
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        <img src="{{ Storage::disk('public')->url($piece->fichier_path) }}" alt="Pièce jointe"
                             class="h-24 rounded-md object-cover">
                        <label class="mt-1 inline-flex items-center gap-2">
                            <input type="checkbox" name="supprimer_pieces[]" value="{{ $piece->id }}">
                            Supprimer
                        </label>
                    </div>
                @endforeach
            </div>
        @endif

        <input id="pieces_jointes" name="pieces_jointes[]" type="file" multiple accept="image/png,image/jpeg"
               class="mt-2 block w-full text-sm text-gray-700 dark:text-gray-300">
        <x-input-error class="mt-2" :messages="$errors->get('pieces_jointes')" />
        <x-input-error class="mt-2" :messages="$errors->get('pieces_jointes.*')" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ $submit ?? 'Enregistrer' }}</x-primary-button>
        <a href="{{ route('signalements.index') }}"
           class="text-sm text-gray-600 dark:text-gray-400 underline">Annuler</a>
    </div>
</form>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof L === 'undefined') { return; }

        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');

        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        const hasPoint = !isNaN(lat) && !isNaN(lng);

        const map = L.map('map-picker').setView(hasPoint ? [lat, lng] : [33.5731, -7.5898], hasPoint ? 16 : 12);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        const adresseInput = document.getElementById('adresse');
        const statusEl = document.getElementById('map-status');

        let marker = null;

        function placeMarker(latlng) {
            if (marker) {
                marker.setLatLng(latlng);
            } else {
                marker = L.marker(latlng, { draggable: true }).addTo(map);
                marker.on('dragend', function () { setPoint(marker.getLatLng(), false); });
            }
        }

        async function remplirAdresse(latlng) {
            if (!adresseInput || adresseInput.value.trim() !== '') { return; }
            try {
                statusEl.textContent = 'Recherche de l\'adresse…';
                const r = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=fr&lat='
                    + latlng.lat + '&lon=' + latlng.lng);
                const d = await r.json();
                if (d && d.display_name && adresseInput.value.trim() === '') {
                    adresseInput.value = d.display_name.substring(0, 255);
                }
            } catch (e) {  }
            statusEl.textContent = '';
        }

        function setPoint(latlng, recentrer) {
            placeMarker(latlng);
            latInput.value = Number(latlng.lat).toFixed(7);
            lngInput.value = Number(latlng.lng).toFixed(7);
            if (recentrer) { map.setView(latlng, Math.max(map.getZoom(), 16)); }
            remplirAdresse(latlng);
        }

        if (hasPoint) { placeMarker([lat, lng]); }

        map.on('click', function (e) { setPoint(e.latlng, false); });

        document.getElementById('btn-ma-position').addEventListener('click', function () {
            if (!navigator.geolocation) { statusEl.textContent = 'Géolocalisation non disponible.'; return; }
            statusEl.textContent = 'Localisation en cours…';
            navigator.geolocation.getCurrentPosition(function (pos) {
                statusEl.textContent = '';
                setPoint(L.latLng(pos.coords.latitude, pos.coords.longitude), true);
            }, function () {
                statusEl.textContent = 'Position refusée ou indisponible : cliquez sur la carte.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        });

        setTimeout(function () { map.invalidateSize(); }, 200);

        function syncFromInputs() {
            const la = parseFloat(latInput.value);
            const lo = parseFloat(lngInput.value);
            if (!isNaN(la) && !isNaN(lo) && Math.abs(la) <= 90 && Math.abs(lo) <= 180) {
                placeMarker([la, lo]);
                map.setView([la, lo], Math.max(map.getZoom(), 14));
            }
        }
        latInput.addEventListener('change', syncFromInputs);
        lngInput.addEventListener('change', syncFromInputs);
    });
</script>
