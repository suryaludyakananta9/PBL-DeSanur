import L from 'leaflet';

/* Basemap berbasis data OpenStreetMap (SRS: Leaflet + OpenStreetMap).
   "Voyager" (CARTO) memberi tampilan bersih ala aplikasi peta modern. */
export const TILE_STYLES = [
    {
        name: 'Voyager',
        url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
        options: { subdomains: 'abcd', maxZoom: 20, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>' },
    },
    {
        name: 'OpenStreetMap',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        options: { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' },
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
