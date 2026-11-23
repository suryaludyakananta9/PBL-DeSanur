/* Menu akun di header: tombol avatar membuka kartu menu.
   Ditutup lewat klik di luar, tombol Esc, atau saat fokus keyboard keluar dari menu. */
export function initAccountMenu() {
    document.querySelectorAll('[data-account]').forEach((root) => {
        const btn = root.querySelector('[data-account-toggle]');
        const menu = root.querySelector('[data-account-menu]');
        if (!btn || !menu) return;
        const items = () => [...menu.querySelectorAll('a, button')];

        const open = (focusFirst = false) => {
            menu.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            if (focusFirst) items()[0]?.focus();
        };
        const close = (returnFocus = false) => {
            if (menu.hidden) return;
            menu.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            if (returnFocus) btn.focus();
        };

        btn.addEventListener('click', () => (menu.hidden ? open() : close()));
        btn.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); open(true); }
        });
        menu.addEventListener('keydown', (e) => {
            const list = items();
            const i = list.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length]?.focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length]?.focus(); }
        });
        // Fase capture: tetap jalan walau komponen lain (pemilih bahasa) menghentikan klik.
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) close(); }, true);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(root.contains(document.activeElement)); });
        root.addEventListener('focusout', (e) => { if (e.relatedTarget && !root.contains(e.relatedTarget)) close(); });
        // Kembali lewat tombol Back: jangan biarkan menu tetap terbuka.
        window.addEventListener('pageshow', (e) => { if (e.persisted) close(); });
    });
}
