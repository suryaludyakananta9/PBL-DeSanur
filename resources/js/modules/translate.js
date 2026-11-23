/* Bahasa DeSanur (hybrid). Lihat juga partials/translate-head & App\Support\Locale.

   1. Bahasa sistem (Indonesia / English) dirender langsung oleh server sesuai bahasa perangkat
      atau pilihan terakhir pengunjung. File ini tidak perlu melakukan apa pun untuk itu.

   2. Fitur translate BAWAAN BROWSER (Chrome, Edge, dan browser lain yang menandai halaman saat
      diterjemahkan) dipantau. Saat pengunjung menerjemahkan halaman lewat browser, bahasa
      tujuannya langsung disimpan sebagai bahasa pilihan (cookie desanur_lang, 1 tahun):
        - Indonesia / Inggris  -> halaman berikutnya dirender asli oleh server (tanpa penerjemah);
        - bahasa lain          -> halaman berikutnya otomatis diterjemahkan Google Translate.
      Jadi bahasa tidak berubah saat pindah halaman, dan tetap dipakai pada kunjungan berikutnya.
      "Tampilkan halaman asli" di browser membatalkan pilihan tersebut.

   3. Menu "Bahasa": Indonesia / English (tautan biasa ke /bahasa/{kode}), semua bahasa Google
      Translate, dan "Ikuti bahasa perangkat". */
import { t } from './i18n.js';
import { showToast } from './ui.js';

const cfg = () => window.DESANUR_LANG || { locale: 'id', target: null, native: ['id', 'en'], normalize: (x) => x, setGoogtrans() {}, setChoice() {} };
const isNative = (code) => cfg().native.includes(code);

let languages = []; // [{ code, name }] dari widget Google
let appliedByUs = null; // atribut lang yang diubah oleh skrip ini (bukan oleh browser)

/* ------------------------------------------------------------------ util */
function readCookie(name) {
    const m = document.cookie.match(new RegExp(`(?:^|;\\s*)${name}=([^;]*)`));
    return m ? decodeURIComponent(m[1]) : null;
}
const combo = () => document.querySelector('.goog-te-combo');
const currentCode = () => cfg().target || cfg().locale;
const shortCode = (code) => String(code).split('-')[0].toUpperCase();

function languageName(code) {
    try {
        const own = new Intl.DisplayNames([code], { type: 'language' }).of(code);
        if (own && own.toLowerCase() !== code.toLowerCase()) return own;
    } catch (e) { /* Intl tidak mendukung kode ini */ }
    return languages.find((l) => l.code === code)?.name || code;
}

/* ------------------------------------------------- deteksi translate browser */
const initialChoice = readCookie(cfg().cookie); // pilihan sebelum halaman ini dibuka
const serverLang = document.documentElement.getAttribute('lang'); // bahasa yang dikirim server
let rememberedFromBrowser = null;

function widgetActive() {
    return Boolean(cfg().target) || Boolean(combo()?.value);
}

function remember(code) {
    if (!code || code === rememberedFromBrowser) return;
    rememberedFromBrowser = code;
    cfg().setChoice(code);
    // Halaman ini sudah diterjemahkan browser; halaman berikutnya ditangani DeSanur.
    showToast(t('Bahasa :name dipakai otomatis di halaman berikutnya dan saat kamu kembali.', { name: languageName(code) }));
    updatePickers(code, t('Dari translate browser'));
}

function forgetBrowserChoice() {
    if (!rememberedFromBrowser) return;
    rememberedFromBrowser = null;
    cfg().setChoice(initialChoice ? cfg().normalize(initialChoice) : null);
    updatePickers(currentCode(), null);
}

function inspectDocumentLanguage() {
    const html = document.documentElement;
    const raw = html.getAttribute('lang');
    const code = cfg().normalize(raw);
    const translatedByBrowser = html.classList.contains('translated-ltr') || html.classList.contains('translated-rtl');

    // Kembali ke halaman asli ("Show original" / "Tampilkan halaman asli").
    if (!translatedByBrowser && (raw === serverLang || code === cfg().normalize(serverLang))) {
        forgetBrowserChoice();
        return;
    }
    if (!code || raw === appliedByUs) return;
    if (code === cfg().normalize(serverLang) || code === cfg().target) return;
    // Bahasa diganti oleh widget DeSanur sendiri: bukan translate browser.
    if (widgetActive() && combo()?.value === code) return;

    remember(code);
}

function watchBrowserTranslate() {
    const observer = new MutationObserver(() => inspectDocumentLanguage());
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['lang', 'class'] });
}

/* --------------------------------------------------------- widget Google */
function readLanguages() {
    const sel = combo();
    if (!sel || sel.options.length < 2) return false;
    const natives = cfg().native;
    languages = [...sel.options]
        .filter((o) => o.value && !natives.includes(cfg().normalize(o.value)))
        .map((o) => ({ code: o.value, name: o.textContent.trim() }))
        .sort((a, b) => a.name.localeCompare(b.name, cfg().locale));
    return true;
}

function ensureWidget() {
    if (combo()) return;
    if (typeof window.DESANUR_LOAD_TRANSLATE === 'function') window.DESANUR_LOAD_TRANSLATE();
}

/** Pilih bahasa lain (Google Translate) dari menu. */
function applyForeign(code) {
    cfg().setChoice(code);
    const sel = combo();
    if (!sel) { window.location.reload(); return; }
    cfg().setGoogtrans(`/${cfg().locale}/${code}`);
    appliedByUs = code;
    document.documentElement.lang = code;
    sel.value = code;
    sel.dispatchEvent(new Event('change'));
    cfg().target = code;
    updatePickers(code, t('Diterjemahkan Google Translate'));
}

/* ------------------------------------------------------------- menu Bahasa */
function renderList(picker, query = '') {
    const ul = picker.querySelector('[data-lang-list]');
    if (!ul) return;
    const cur = currentCode();
    if (!languages.length) {
        const failed = window.__desanurGtFailed;
        ul.innerHTML = '';
        const li = document.createElement('li');
        li.className = 'lang-empty';
        li.textContent = failed ? t('Penerjemah Google belum tersedia. Periksa koneksi internet.') : t('Memuat daftar bahasa…');
        ul.appendChild(li);
        return;
    }
    const q = query.trim().toLowerCase();
    const items = languages.filter((l) => !q || l.name.toLowerCase().includes(q) || l.code.toLowerCase().startsWith(q));
    ul.innerHTML = '';
    if (!items.length) {
        const li = document.createElement('li');
        li.className = 'lang-empty';
        li.textContent = t('Bahasa tidak ditemukan.');
        ul.appendChild(li);
        return;
    }
    items.forEach((l) => {
        const li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', l.code === cur ? 'true' : 'false');
        li.className = l.code === cur ? 'is-current' : '';
        li.dataset.code = l.code;
        li.innerHTML = '<span></span><small class="notranslate" translate="no"></small>';
        li.querySelector('span').textContent = l.name;
        li.querySelector('small').textContent = l.code;
        ul.appendChild(li);
    });
}

function updatePickers(code, hintText) {
    document.querySelectorAll('[data-lang-picker]').forEach((p) => {
        const c = p.querySelector('[data-lang-current]');
        if (c) c.textContent = shortCode(code);
        const hint = p.querySelector('[data-lang-hint]');
        if (hint && hintText) hint.textContent = hintText;
        p.querySelectorAll('[data-lang-native]').forEach((a) => a.classList.toggle('is-current', a.dataset.langNative === code));
        if (!p.querySelector('[data-lang-panel]').hidden) renderList(p, p.querySelector('[data-lang-search]')?.value || '');
    });
}

function closeAll(except) {
    document.querySelectorAll('[data-lang-picker]').forEach((p) => {
        if (p === except) return;
        p.querySelector('[data-lang-panel]').hidden = true;
        p.querySelector('[data-lang-toggle]').setAttribute('aria-expanded', 'false');
    });
}

function bindPicker(p) {
    if (p.dataset.bound) return;
    p.dataset.bound = '1';
    const panel = p.querySelector('[data-lang-panel]');
    const toggle = p.querySelector('[data-lang-toggle]');
    const search = p.querySelector('[data-lang-search]');

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = panel.hidden;
        closeAll(p);
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            ensureWidget(); // daftar bahasa lain diambil dari widget Google
            readLanguages();
            renderList(p, '');
            if (search) search.value = '';
        }
    });
    search?.addEventListener('input', () => renderList(p, search.value));
    search?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const first = p.querySelector('[data-lang-list] li[data-code]');
            if (first) { closeAll(); applyForeign(first.dataset.code); }
        }
        if (e.key === 'Escape') closeAll();
    });
    p.querySelector('[data-lang-list]').addEventListener('click', (e) => {
        const li = e.target.closest('li[data-code]');
        if (!li) return;
        closeAll();
        applyForeign(li.dataset.code);
    });
    panel.addEventListener('click', (e) => e.stopPropagation());
}

/* ----------------------------------------------------------------- start */
export function initTranslate() {
    document.querySelectorAll('[data-lang-picker]').forEach(bindPicker);
    document.addEventListener('click', () => closeAll());
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });

    watchBrowserTranslate();

    // Saat widget Google siap: ambil daftar bahasanya dan lepaskan status "sedang menerjemahkan".
    let tries = 0;
    const poll = () => {
        if (readLanguages()) {
            document.documentElement.classList.remove('is-translating');
            document.querySelectorAll('[data-lang-picker]').forEach((p) => {
                if (!p.querySelector('[data-lang-panel]').hidden) renderList(p, p.querySelector('[data-lang-search]')?.value || '');
            });
            return;
        }
        if (++tries < 60) setTimeout(poll, 250);
        else document.documentElement.classList.remove('is-translating');
    };
    window.addEventListener('desanur:translate-ready', poll);
    window.addEventListener('desanur:translate-failed', () => {
        document.documentElement.classList.remove('is-translating');
        document.querySelectorAll('[data-lang-picker]').forEach((p) => renderList(p));
    });
    if (cfg().target) poll();

    // Livewire mengganti sebagian halaman: pasang ulang menu bila ikut terganti.
    document.addEventListener('livewire:navigated', () => document.querySelectorAll('[data-lang-picker]').forEach(bindPicker));
}
