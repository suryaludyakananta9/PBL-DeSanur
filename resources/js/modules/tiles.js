import L from 'leaflet';

/* SRS: peta interaktif Leaflet.js + OpenStreetMap (default).
   Gaya alternatif "Voyager" (CARTO, data OpenStreetMap) bisa dipilih lewat tombol Gaya Peta. */
export const TILE_STYLES = [
    {
        name: 'OpenStreetMap',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        options: { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' },
    },
    {
        name: 'Voyager',
        url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
        options: { subdomains: 'abcd', maxZoom: 20, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>' },
    },
];

export function addBaseLayer(map, index = 0) {
    const s = TILE_STYLES[index % TILE_STYLES.length];
    return L.tileLayer(s.url, s.options).addTo(map);
}

export function pinIcon(label = '', active = false) {
    return L.divIcon({
        className: `ds-marker${active ? ' active' : ''}`,
        html: `<div class="pin"><span>${label}</span></div><div class="ripple"></div>`,
        iconSize: [42, 52],
        iconAnchor: [21, 50],
        popupAnchor: [0, -50],
    });
}

export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
