import { esc } from './tiles.js';
import { t, rupiah } from './i18n.js';
/* Trip Planner: formulir: pilih durasi & destinasi, meter waktu dan biaya,
   tombol Generate hanya aktif bila jumlah, durasi, dan biaya destinasi sesuai.
   Aturannya sama dengan ItineraryService (server tetap memvalidasi ulang). */
export function initPlannerForm() {
    const form = document.querySelector('[data-planner]');
    if (!form) return;

    const durations = JSON.parse(form.dataset.durations);
    const transfer = Number(form.dataset.transfer);
    const tiles = [...form.querySelectorAll('[data-pick]')];
    const inputs = form.querySelector('[data-picks-inputs]');
    const pickedList = form.querySelector('[data-picked-list]');
    const cap = form.querySelector('[data-capacity]');
    const btn = form.querySelector('[data-generate]');
    const budgetInput = form.querySelector('input[name=budget]');
    const btnHTML = btn.innerHTML;
    const $ = (sel) => form.querySelector(sel);

    let picks = [...inputs.querySelectorAll('input')].map((i) => Number(i.value));
    let blocked = false;
    let submitting = false;
    let fallback = null;

    const currentDuration = () => durations[form.querySelector('input[name=duration]:checked')?.value] || Object.values(durations)[0];
    const tileOf = (id) => tiles.find((tile) => Number(tile.dataset.pick) === id);

    /** Budget yang diisi; null bila kosong/tidak valid (validasi formulir yang menanganinya). */
    function currentBudget() {
        const raw = budgetInput?.value.trim();
        if (!raw) return null;
        const n = Number(raw);
        return Number.isFinite(n) && n >= 0 ? n : null;
    }

    function render() {
        const d = currentDuration();
        const chosen = picks.map(tileOf).filter(Boolean);
        const used = chosen.reduce((sum, tile) => sum + Number(tile.dataset.visit), 0) + Math.max(0, chosen.length - 1) * transfer;
        // Biaya = jumlah harga minimum; destinasi tanpa data harga dihitung Rp0, sama seperti server.
        const cost = chosen.reduce((sum, tile) => sum + Number(tile.dataset.price || 0), 0);
        const budget = currentBudget();
        const unpriced = chosen.some((tile) => tile.dataset.priced !== '1');

        const overTime = used > d.minutes;
        const overCount = chosen.length > d.max;
        const overBudget = budget !== null && cost > budget;
        blocked = overTime || overCount || overBudget;

        $('[data-cap-used]').textContent = used;
        $('[data-cap-limit]').textContent = d.minutes;
        $('[data-cap-count]').textContent = chosen.length;
        $('[data-cap-max]').textContent = d.max;
        $('[data-cap-bar]').style.width = `${Math.min(100, (used / d.minutes) * 100)}%`;
        $('[data-cap-bar]').parentElement.classList.toggle('is-over', overTime || overCount);

        $('[data-cap-cost]').textContent = rupiah(cost);
        $('[data-cap-budget]').textContent = budget === null ? '–' : rupiah(budget);
        const costPct = budget ? (cost / budget) * 100 : (cost > 0 && budget === 0 ? 100 : 0);
        $('[data-cap-cost-bar]').style.width = `${Math.min(100, costPct)}%`;
        $('[data-cap-cost-bar]').parentElement.classList.toggle('is-over', overBudget);
        cap.classList.toggle('over', blocked);
        // Angka yang melewati batas ikut merah, begitu juga kolom Budget, supaya sumber masalahnya jelas.
        $('[data-cap-used]').classList.toggle('is-over', overTime);
        $('[data-cap-count]').classList.toggle('is-over', overCount);
        $('[data-cap-cost]').classList.toggle('is-over', overBudget);
        budgetInput?.classList.toggle('is-over', overBudget);

        const problems = [];
        if (overCount) problems.push(t('Maksimal :max destinasi untuk :label. Hapus :remove destinasi atau pilih durasi lebih panjang.', { max: d.max, label: d.label, remove: chosen.length - d.max }));
        if (overTime) problems.push(t('Melebihi :label sebanyak :over menit. Kurangi destinasi atau pilih durasi lebih panjang.', { label: d.label, over: used - d.minutes }));
        if (overBudget) problems.push(t('Estimasi biaya melebihi budget sebanyak :over. Hapus destinasi atau naikkan budget.', { over: rupiah(cost - budget) }));

        let lines;
        if (problems.length) lines = problems;
        else if (!chosen.length) lines = [t('Pilih destinasi di sebelah kanan, atau biarkan kosong agar sistem memilihkan (rule-based).')];
        else if (budget === null) lines = [t('Sisa :left menit, sesuai durasi. Itinerary siap di-generate.', { left: d.minutes - used })];
        else lines = [t('Sisa :left menit dan :money dari budget. Itinerary siap di-generate.', { left: d.minutes - used, money: rupiah(budget - cost) })];
        if (unpriced && chosen.length) lines.push(t('Destinasi yang belum punya data harga tidak ikut dihitung.'));
        $('[data-cap-msg]').innerHTML = lines.map((l) => `<p>${esc(l)}</p>`).join('');

        if (!submitting) {
            btn.disabled = blocked;
            btn.classList.toggle('is-disabled', blocked);
        }

        tiles.forEach((tile) => {
            const idx = picks.indexOf(Number(tile.dataset.pick));
            tile.classList.toggle('is-picked', idx > -1);
            tile.querySelector('[data-mark]').textContent = idx > -1 ? idx + 1 : '+';
        });

        inputs.innerHTML = picks.map((id) => `<input type="hidden" name="picks[]" value="${Number(id)}">`).join('');
        pickedList.innerHTML = chosen.map((tile, i) => `
            <div class="row">
                <b>${i + 1}</b>
                <img src="${esc(tile.dataset.img)}" alt="" data-fallback>
                <span>${esc(tile.dataset.name)}<br><small style="opacity:.6">±${esc(t(':count menit', { count: tile.dataset.visit }))} · <span style="white-space:nowrap">${esc(tile.dataset.priceLabel || '')}</span></small></span>
                <button type="button" data-unpick="${esc(tile.dataset.pick)}" aria-label="${esc(t('Hapus dari Trip Planner'))}">×</button>
            </div>`).join('');
    }

    tiles.forEach((tile) => tile.addEventListener('click', () => {
        const id = Number(tile.dataset.pick);
        picks = picks.includes(id) ? picks.filter((p) => p !== id) : [...picks, id];
        render();
    }));
    pickedList.addEventListener('click', (e) => {
        const b = e.target.closest('[data-unpick]');
        if (!b) return;
        picks = picks.filter((p) => p !== Number(b.dataset.unpick));
        render();
    });
    form.querySelectorAll('input[name=duration]').forEach((r) => r.addEventListener('change', render));
    budgetInput?.addEventListener('input', render);

    form.querySelector('[data-picker-filter]')?.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-cat]');
        if (!b) return;
        form.querySelectorAll('[data-picker-filter] button').forEach((x) => x.classList.toggle('active', x === b));
        tiles.forEach((tile) => { tile.hidden = b.dataset.cat !== '' && tile.dataset.cat !== b.dataset.cat; });
    });

    // Kirim formulir; lokasi pengguna dipakai sebagai titik awal pengurutan (opsional).
    function setLoading(text) {
        submitting = true;
        btn.classList.add('is-disabled');
        btn.setAttribute('aria-busy', 'true');
        btn.textContent = text;
    }

    /** Kembalikan tombol Generate seperti semula (dipakai saat halaman dibuka lagi lewat tombol Back). */
    function resetSubmit() {
        submitting = false;
        clearTimeout(fallback);
        btn.innerHTML = btnHTML;
        btn.removeAttribute('aria-busy');
        render();
    }

    form.addEventListener('submit', (e) => {
        if (submitting || blocked) {
            e.preventDefault();
            return;
        }
        const useLoc = form.querySelector('[data-use-location]')?.checked;
        if (!useLoc || !('geolocation' in navigator)) {
            setLoading(t('Memproses…'));
            return;
        }
        e.preventDefault();
        setLoading(t('Mencari lokasimu…'));

        let sent = false;
        const go = () => {
            if (sent || !submitting) return;
            sent = true;
            clearTimeout(fallback);
            form.submit();
        };
        // Bila izin lokasi tidak dijawab, browser tidak memanggil callback apa pun:
        // setelah 8 detik formulir tetap dikirim tanpa lokasi.
        fallback = setTimeout(go, 8000);
        navigator.geolocation.getCurrentPosition((pos) => {
            form.querySelector('[name=origin_lat]').value = pos.coords.latitude;
            form.querySelector('[name=origin_lng]').value = pos.coords.longitude;
            go();
        }, go, { timeout: 5000, maximumAge: 60000 });
    });

    // Back dari halaman Login: browser memulihkan halaman dari back-forward cache
    // lengkap dengan tombol "Mencari lokasimu…". Pulihkan agar bisa Generate lagi.
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) resetSubmit();
    });

    render();
}
