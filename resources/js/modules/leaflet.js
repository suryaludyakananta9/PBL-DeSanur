import L from 'leaflet';
import { addBaseLayer, pinIcon, esc } from './tiles.js';
import { t } from './i18n.js';

/* Peta detail destinasi (UC-06) dan pemilih koordinat admin (UC-12). */
export function initLeafletMaps() {
    const el = document.getElementById('destination-map');
    if (el && !el.dataset.ready) {
        el.dataset.ready = '1';
        const lat = Number(el.dataset.lat);
        const lng = Number(el.dataset.lng);
        el.classList.add('notranslate'); el.setAttribute('translate', 'no');
        const map = L.map(el, { scrollWheelZoom: false, zoomControl: false }).setView([lat, lng], 16);
        L.control.zoom({ position: 'bottomright' }).addTo(map);
        addBaseLayer(map);
        L.marker([lat, lng], { icon: pinIcon('<svg class="icon" style="width:18px;height:18px"><use href="#i-pin"/></svg>', true) })
            .addTo(map)
            .bindPopup(`<div class="ds-pop"><img src="${esc(el.dataset.image)}" alt=""><div class="b"><small>${esc(t('Lokasi'))}</small><h4>${esc(el.dataset.name)}</h4></div></div>`);
    }

    const pick = document.getElementById('admin-pick-map');
    if (pick && !pick.dataset.ready) {
        pick.dataset.ready = '1';
        const latInput = document.querySelector('[data-lat-input]');
        const lngInput = document.querySelector('[data-lng-input]');
        const has = pick.dataset.lat && pick.dataset.lng;
        const start = has ? [Number(pick.dataset.lat), Number(pick.dataset.lng)] : [-8.6905, 115.261];
        pick.classList.add('notranslate'); pick.setAttribute('translate', 'no');
        const map = L.map(pick).setView(start, has ? 16 : 14);
        addBaseLayer(map);
        let marker = has ? L.marker(start, { icon: pinIcon('', true) }).addTo(map) : null;
        const set = (latlng) => {
            if (!marker) marker = L.marker(latlng, { icon: pinIcon('', true) }).addTo(map);
            marker.setLatLng(latlng);
        };
        map.on('click', (e) => {
            set(e.latlng);
            latInput.value = e.latlng.lat.toFixed(8);
            lngInput.value = e.latlng.lng.toFixed(8);
        });
        [latInput, lngInput].forEach((i) => i?.addEventListener('change', () => {
            const la = parseFloat(latInput.value);
            const ln = parseFloat(lngInput.value);
            if (!Number.isNaN(la) && !Number.isNaN(ln)) { set([la, ln]); map.setView([la, ln], 16); }
        }));
    }
}
