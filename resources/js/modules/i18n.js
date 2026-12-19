/* Teks antarmuka untuk JavaScript dalam bahasa tampilan (id / en).
   Kamus dikirim server di <script type="application/json" id="desanur-i18n"> (partials/i18n-js),
   kuncinya teks Indonesia asli, jadi bila kamus tidak ada teks asli tetap tampil. */
let dict = null;

function load() {
    if (dict) return dict;
    try {
        dict = JSON.parse(document.getElementById('desanur-i18n')?.textContent || '{}');
    } catch (e) {
        dict = {};
    }
    return dict;
}

/** t('Sisa :left menit', { left: 30 }) */
export function t(key, vars = {}) {
    let text = load()[key] ?? key;
    Object.keys(vars).forEach((k) => { text = text.split(`:${k}`).join(String(vars[k])); });
    return text;
}

/** Bahasa sistem yang sedang dirender (id / en). */
export const locale = () => document.documentElement.dataset.locale || 'id';

/** Angka km sesuai bahasa: id 1,2 · en 1.2 */
export const decimal = (n, digits = 1) => {
    const s = Number(n).toFixed(digits);
    return locale() === 'id' ? s.replace('.', ',') : s;
};

/** Rupiah sesuai bahasa: id Rp150.000 · en Rp150,000 (sama dengan Format::rupiah di PHP). */
export const rupiah = (n) => 'Rp' + new Intl.NumberFormat(locale() === 'id' ? 'id-ID' : 'en-US', { maximumFractionDigits: 0 }).format(Math.round(Number(n) || 0));
