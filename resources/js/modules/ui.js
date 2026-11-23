import { t } from './i18n.js';
/* UI umum DeSanur: header ala AYANA, intro sinematik, reveal, toast, rail, menu. */

export function showToast(message, type = 'success') {
    const stack = document.querySelector('[data-toasts]');
    if (!stack || !message) return;
    const el = document.createElement('div');
    el.className = `toast ${type === 'error' ? 'error' : ''}`;
    el.innerHTML = `<svg class="icon"><use href="#i-${type === 'error' ? 'info' : 'check'}"/></svg><span></span>`;
    el.querySelector('span').textContent = message;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 4200);
}

function initToasts() {
    document.querySelectorAll('[data-autohide]').forEach((el) => setTimeout(() => el.remove(), 4800));
    document.addEventListener('livewire:init', () => {
        window.Livewire.on('toast', (payload) => {
            const p = Array.isArray(payload) ? payload[0] : payload;
            showToast(p?.message);
        });
    });
}

function initHeader() {
    const header = document.querySelector('[data-header]');
    if (!header) return;
    const staticLight = header.classList.contains('on-light');
    let ticking = false;

    const toneAt = () => {
        const els = document.elementsFromPoint(window.innerWidth / 2, 36);
        for (const el of els) {
            if (header.contains(el)) continue;
            const t = el.closest('[data-tone]');
            if (t) return t.dataset.tone;
        }
        return document.body.dataset.tone || 'light';
    };

    const update = () => {
        ticking = false;
        header.classList.toggle('is-condensed', window.scrollY > 90);
        if (!staticLight) header.classList.toggle('on-light', toneAt() === 'light');
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('resize', update);
    update();
}

function initMenu() {
    const menu = document.querySelector('[data-menu]');
    document.querySelector('[data-menu-open]')?.addEventListener('click', () => { menu?.classList.add('open'); menu?.setAttribute('aria-hidden', 'false'); });
    menu?.querySelector('[data-menu-close]')?.addEventListener('click', () => { menu.classList.remove('open'); menu.setAttribute('aria-hidden', 'true'); });
    document.querySelector('[data-admin-menu]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        document.querySelector('[data-admin-side]')?.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
        const side = document.querySelector('[data-admin-side].open');
        if (side && !side.contains(e.target)) side.classList.remove('open');
    });
}

function initReveal() {
    const items = document.querySelectorAll('.reveal:not(.in), .split-line:not(.in)');
    if (!('IntersectionObserver' in window)) { items.forEach((el) => el.classList.add('in')); return; }
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) { entry.target.classList.add('in'); io.unobserve(entry.target); }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach((el) => {
        if (el.closest('.home-hero')) return; // dikendalikan oleh intro
        io.observe(el);
    });
}

/* Intro sinematik (mengacu video referensi):
   layar gelap → bingkai foto/video muncul → membesar layar penuh → header & judul tampil. */
function initIntro() {
    const root = document.documentElement;
    const hero = document.querySelector('[data-home-hero]');
    if (!hero) { root.classList.remove('intro-play'); return; }
    const content = hero.querySelector('.hero-content');

    let seen = false;
    try { seen = sessionStorage.getItem('desanur-intro') === '1'; } catch (e) { /* storage tidak tersedia */ }
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const finish = () => {
        root.classList.remove('intro-play');
        root.classList.add('intro-done');
        content?.classList.add('in');
    };

    if (seen || reduce) { finish(); return; }

    setTimeout(() => root.classList.add('intro-frame'), 250);
    setTimeout(() => { root.classList.remove('intro-play'); content?.classList.add('in'); }, 1350);
    setTimeout(() => {
        root.classList.add('intro-done');
        try { sessionStorage.setItem('desanur-intro', '1'); } catch (e) { /* abaikan */ }
    }, 3200);
}

function initVideo() {
    const video = document.querySelector('[data-hero-video]');
    const btn = document.querySelector('[data-video-toggle]');
    if (!video || !btn) return;
    video.play?.().catch(() => {});
    btn.addEventListener('click', () => {
        if (video.paused) { video.play(); btn.innerHTML = '<svg class="icon"><use href="#i-pause"/></svg>'; btn.setAttribute('aria-label', t('Jeda video')); }
        else { video.pause(); btn.innerHTML = '<svg class="icon"><use href="#i-play"/></svg>'; btn.setAttribute('aria-label', t('Putar video')); }
    });
}

function initRails() {
    document.querySelectorAll('[data-rail-prev],[data-rail-next]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const name = btn.dataset.railPrev || btn.dataset.railNext;
            const rail = document.querySelector(`[data-rail="${name}"]`);
            if (!rail) return;
            const step = rail.firstElementChild?.getBoundingClientRect().width || 320;
            rail.scrollBy({ left: (btn.dataset.railPrev ? -1 : 1) * (step + 24), behavior: 'smooth' });
        });
    });
}

function initConfirm() {
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-confirm]');
        if (el && !window.confirm(el.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
    }, true);
}

export function initUi() {
    initToasts();
    initIntro();
    initHeader();
    initMenu();
    initReveal();
    initVideo();
    initRails();
    initConfirm();
    document.addEventListener('livewire:navigated', initReveal);
    document.addEventListener('livewire:init', () => {
        window.Livewire.hook('morphed', () => initReveal());
    });
}
