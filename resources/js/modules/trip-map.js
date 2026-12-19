import L from 'leaflet';
import { addBaseLayer, pinIcon, esc } from './tiles.js';
import { t, decimal } from './i18n.js';

/* =============================================================================
   Trip Planner: peta hasil itinerary (UC-08), UI/UX utama DeSanur.
   - Marker bernomor sesuai urutan kunjungan.
   - Garis lurus penghubung 1 → 2 → 3 … (sesuai SRS; bukan rute jalan).
   - Lokasi pengguna realtime (watchPosition) + garis putus-putus ke destinasi 1.
   - Tombol "Buka di Google Maps" otomatis memakai lokasi pengguna sebagai titik awal.
   ============================================================================= */

const haversine = (a, b) => {
    const R = 6371;
    const dLat = ((b[0] - a[0]) * Math.PI) / 180;
    const dLng = ((b[1] - a[1]) * Math.PI) / 180;
    const x = Math.sin(dLat / 2) ** 2 + Math.cos((a[0] * Math.PI) / 180) * Math.cos((b[0] * Math.PI) / 180) * Math.sin(dLng / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
};
const fmtKm = (km) => (km < 1 ? `${Math.round(km * 1000)} m` : `${decimal(km)} km`);

export function initTripMap() {
    const el = document.getElementById('trip-map');
    const dataEl = document.getElementById('trip-data');
    if (!el || !dataEl || el.dataset.ready) return;
    el.dataset.ready = '1';

    const data = JSON.parse(dataEl.textContent);
    let stops = data.stops.filter((s) => s.lat != null && s.lng != null);
    const pill = document.querySelector('[data-live-pill]');
    const pillText = document.querySelector('[data-live-text]');
    const originText = document.querySelector('[data-origin-text]');
    const liveLeg = document.querySelector('[data-live-leg]');
    const gmapsBtn = document.querySelector('[data-gmaps]');
    const list = document.querySelector('[data-trip-list]');

    // Awal: pandangan pulau Bali, lalu terbang ke titik destinasi pertama.
    const map = L.map(el, { zoomControl: false, attributionControl: true, zoomSnap: 0.25 }).setView([-8.42, 115.19], 10);
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    let tileIndex = 0;
    let base = addBaseLayer(map, tileIndex);

    const routeLayer = L.layerGroup().addTo(map);
    let markers = [];
    let active = -1;
    let user = null; // [lat, lng]
    let userMarker = null;
    let userAccuracy = null;
    let userLine = null;
    let watchId = null;
    let firstFix = true;

    const isDesktop = () => window.matchMedia('(min-width: 961px)').matches;
    const fitPadding = () => (isDesktop() ? { paddingTopLeft: [480, 190], paddingBottomRight: [180, 110] } : { padding: [50, 50] });

    const popupHtml = (s) => `
        <div class="ds-pop">
            <img src="${esc(s.image)}" alt="" data-fallback>
            <div class="b">
                <small>${Number(s.seq)}. ${esc(s.category)}</small>
                <h4>${esc(s.name)}</h4>
                <p>${esc(s.arrive)} – ${esc(s.depart)} · ${esc(t(':count menit', { count: Number(s.planned) }))} · ${esc(s.price)}</p>
                <div class="l">
                    <a class="dark" href="${dirUrl(s)}" target="_blank" rel="noopener noreferrer">${esc(t('Arahkan'))}</a>
                    <a href="${esc(s.url)}">${esc(t('Detail'))}</a>
                </div>
            </div>
        </div>`;

    const dirUrl = (s) => {
        const p = new URLSearchParams({ api: '1', destination: `${s.lat},${s.lng}`, travelmode: 'driving' });
        if (user) p.set('origin', `${user[0]},${user[1]}`);
        return `https://www.google.com/maps/dir/?${p.toString()}`;
    };

    const fullRouteUrl = () => {
        if (!stops.length) return '#';
        const pts = stops.map((s) => `${s.lat},${s.lng}`);
        const p = new URLSearchParams({ api: '1', destination: pts[pts.length - 1], travelmode: 'driving' });
        if (pts.length > 1) p.set('waypoints', pts.slice(0, -1).join('|'));
        if (user) p.set('origin', `${user[0]},${user[1]}`);
        return `https://www.google.com/maps/dir/?${p.toString()}`;
    };

    function drawRoute() {
        routeLayer.clearLayers();
        markers.forEach((m) => m.remove());
        markers = [];
        const latlngs = stops.map((s) => [s.lat, s.lng]);
        if (latlngs.length > 1) {
            L.polyline(latlngs, { color: '#13201f', weight: 11, opacity: 0.12, lineCap: 'round', lineJoin: 'round' }).addTo(routeLayer);
            L.polyline(latlngs, { color: '#13201f', weight: 4.5, opacity: 0.9, lineCap: 'round', lineJoin: 'round' }).addTo(routeLayer);
            L.polyline(latlngs, { color: '#e9d3a8', weight: 4.5, opacity: 1, className: 'route-flow', lineCap: 'round' }).addTo(routeLayer);
        }
        stops.forEach((s, i) => {
            s.seq = i + 1;
            const m = L.marker([s.lat, s.lng], { icon: pinIcon(s.seq, i === active), riseOnHover: true, zIndexOffset: 1000 - i })
                .addTo(map)
                .bindPopup(popupHtml(s), { closeButton: false, offset: [0, -4], autoPanPaddingTopLeft: isDesktop() ? [460, 120] : [20, 80] });
            m.on('click', () => setActive(i, false));
            markers.push(m);
        });
        if (gmapsBtn) gmapsBtn.href = fullRouteUrl();
        updateUserLine();
    }

    function setActive(i, fly = true) {
        active = i;
        markers.forEach((m, idx) => m.setIcon(pinIcon(idx + 1, idx === i)));
        list?.querySelectorAll('[data-stop]').forEach((row, idx) => row.classList.toggle('active', idx === i));
        const s = stops[i];
        if (!s) return;
        if (fly) {
            map.flyTo([s.lat, s.lng], Math.max(map.getZoom(), 16), { duration: 1.2 });
            map.once('moveend', () => markers[i]?.openPopup());
        } else {
            markers[i]?.openPopup();
        }
        const row = list?.querySelectorAll('[data-stop]')[i];
        row?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function fitAll() {
        const pts = stops.map((s) => [s.lat, s.lng]);
        if (user) pts.push(user);
        if (!pts.length) return;
        if (pts.length === 1) { map.flyTo(pts[0], 16); return; }
        map.flyToBounds(L.latLngBounds(pts), { ...fitPadding(), duration: 1.4, maxZoom: 17 });
    }

    // ---------------------------------------------------------- Lokasi realtime
    function updateUserLine() {
        if (userLine) { userLine.remove(); userLine = null; }
        if (!user || !stops.length) return;
        const first = [stops[0].lat, stops[0].lng];
        userLine = L.polyline([user, first], { color: '#2f7de1', weight: 3.5, opacity: 0.95, dashArray: '2 10', lineCap: 'round', className: 'route-flow' }).addTo(map);
        const km = haversine(user, first);
        const text = `${esc(t('Kamu'))} → <b>1. ${esc(stops[0].name)}</b> · ${esc(t(':distance garis lurus', { distance: fmtKm(km) }))}`;
        if (pillText) pillText.innerHTML = text;
        if (liveLeg) liveLeg.textContent = `↓ ${t(':distance garis lurus dari lokasimu ke destinasi 1 (realtime)', { distance: fmtKm(km) })}`;
        if (originText) originText.textContent = t('Lokasi kamu saat ini (realtime)');
        pill?.classList.remove('off');
        if (gmapsBtn) gmapsBtn.href = fullRouteUrl();
        document.querySelectorAll('[data-dir-link]').forEach((a) => {
            const p = new URLSearchParams({ api: '1', destination: `${a.dataset.lat},${a.dataset.lng}`, origin: `${user[0]},${user[1]}`, travelmode: 'driving' });
            a.href = `https://www.google.com/maps/dir/?${p.toString()}`;
        });
    }

    function onPosition(pos) {
        user = [pos.coords.latitude, pos.coords.longitude];
        if (!userMarker) {
            userMarker = L.marker(user, {
                icon: L.divIcon({ className: '', html: '<div class="ds-user-heading"></div><div class="ds-user"></div>', iconSize: [22, 22], iconAnchor: [11, 11] }),
                zIndexOffset: 2000,
                title: t('Lokasi kamu'),
            }).addTo(map).bindTooltip(t('Lokasi kamu'), { direction: 'top', offset: [0, -12] });
            userAccuracy = L.circle(user, { radius: pos.coords.accuracy || 30, color: '#2f7de1', weight: 1, fillOpacity: 0.08 }).addTo(map);
        } else {
            userMarker.setLatLng(user);
            userAccuracy?.setLatLng(user).setRadius(pos.coords.accuracy || 30);
        }
        updateUserLine();
        document.querySelector('[data-locate]')?.classList.add('is-on');
        if (firstFix) { firstFix = false; if (introDone) fitAll(); }
    }

    function onPositionError(err) {
        pill?.classList.add('off');
        const msg = err && err.code === 1
            ? t('Izin lokasi ditolak. Rute dimulai dari destinasi 1')
            : t('Lokasi belum tersedia. Rute dimulai dari destinasi 1');
        if (pillText) pillText.textContent = msg;
        if (originText) originText.textContent = t('Lokasi kamu tidak tersedia');
        if (liveLeg) liveLeg.style.display = 'none';
        document.querySelector('[data-locate]')?.classList.remove('is-on');
    }

    function startTracking() {
        if (!('geolocation' in navigator)) { onPositionError(); return; }
        if (watchId !== null) return;
        watchId = navigator.geolocation.watchPosition(onPosition, onPositionError, { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 });
    }

    function stopTracking() {
        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        watchId = null;
        document.querySelector('[data-locate]')?.classList.remove('is-on');
    }

    // ---------------------------------------------------------------- Kontrol
    document.querySelector('[data-locate]')?.addEventListener('click', () => {
        if (watchId !== null && user) { map.flyTo(user, 16, { duration: 1 }); return; }
        if (liveLeg) liveLeg.style.display = '';
        startTracking();
    });
    document.querySelector('[data-fit]')?.addEventListener('click', fitAll);
    document.querySelector('[data-tiles]')?.addEventListener('click', () => {
        base.remove();
        tileIndex += 1;
        base = addBaseLayer(map, tileIndex);
    });

    list?.addEventListener('click', (e) => {
        if (e.target.closest('a, button, input')) return;
        const row = e.target.closest('[data-stop]');
        if (!row) return;
        const idx = [...list.querySelectorAll('[data-stop]')].indexOf(row);
        setActive(idx);
    });
    list?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('[data-stop]')) {
            setActive([...list.querySelectorAll('[data-stop]')].indexOf(e.target));
        }
    });

    // Mode itinerary tersimpan: ubah urutan / hapus item, lalu simpan.
    const editForm = document.querySelector('[data-edit-form]');
    if (editForm) {
        const rows = () => [...list.querySelectorAll('[data-stop]')];
        const renumber = () => {
            rows().forEach((row, i) => { row.querySelector('[data-num]').textContent = i + 1; });
            list.querySelectorAll('.leg:not([data-live-leg])').forEach((leg) => { leg.style.visibility = 'hidden'; leg.style.height = '6px'; leg.style.padding = '0'; });
            stops = rows().map((row) => data.stops.find((s) => String(s.id) === row.dataset.stopId)).filter(Boolean);
            active = -1;
            drawRoute();
        };
        list.addEventListener('click', (e) => {
            const move = e.target.closest('[data-move]');
            const remove = e.target.closest('[data-remove]');
            const row = e.target.closest('[data-stop]');
            if (!row || (!move && !remove)) return;
            if (move) {
                const dir = Number(move.dataset.move);
                const all = rows();
                const i = all.indexOf(row);
                const target = all[i + dir];
                if (!target) return;
                if (dir < 0) target.before(row); else target.after(row);
            }
            if (remove) {
                if (rows().length <= 1) { window.alert(t('Itinerary minimal berisi 1 destinasi. Gunakan tombol Hapus untuk menghapus itinerary.')); return; }
                row.remove();
            }
            renumber();
        });
        editForm.addEventListener('submit', () => {
            editForm.querySelectorAll('input[name^="items["]').forEach((i) => i.remove());
            rows().forEach((row, i) => {
                const id = row.querySelector('[data-item-id]').value;
                const dur = row.querySelector('[data-item-duration]').value;
                editForm.insertAdjacentHTML('beforeend', `<input type="hidden" name="items[${i}][id]" value="${Number(id)}"><input type="hidden" name="items[${i}][planned_duration]" value="${Number(dur)}">`);
            });
        });
    }

    // Modal simpan
    const modal = document.querySelector('[data-save-modal]');
    document.querySelector('[data-open-save]')?.addEventListener('click', () => { modal?.removeAttribute('hidden'); modal?.querySelector('input[name=title]')?.select(); });
    modal?.querySelector('[data-close-save]')?.addEventListener('click', () => modal.setAttribute('hidden', ''));
    modal?.addEventListener('click', (e) => { if (e.target === modal) modal.setAttribute('hidden', ''); });

    // ------------------------------------------------------------------ Intro
    drawRoute();
    let introDone = false;
    if (stops.length) {
        // 1) langsung tampilkan titik lokasi awal (destinasi 1)
        setTimeout(() => {
            map.flyTo([stops[0].lat, stops[0].lng], 16.5, { duration: 2.2 });
            setActive(0, false);
        }, 500);
        // 2) lalu perlihatkan seluruh rute 1 → 2 → 3 … (dan lokasi pengguna bila ada)
        setTimeout(() => { introDone = true; map.closePopup(); fitAll(); }, 3600);
    }
    startTracking();
    window.addEventListener('beforeunload', stopTracking);
}
