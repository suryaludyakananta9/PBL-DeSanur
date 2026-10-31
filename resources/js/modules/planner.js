/* Trip Planner — formulir: pilih durasi & destinasi, meter kapasitas waktu,
   tombol Generate hanya aktif bila jumlah & durasi destinasi sesuai. */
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
    const $ = (sel) => form.querySelector(sel);

    let picks = [...inputs.querySelectorAll('input')].map((i) => Number(i.value));

    const currentDuration = () => durations[form.querySelector('input[name=duration]:checked')?.value] || Object.values(durations)[0];
    const tileOf = (id) => tiles.find((t) => Number(t.dataset.pick) === id);

    function render() {
        const d = currentDuration();
        const chosen = picks.map(tileOf).filter(Boolean);
        const used = chosen.reduce((sum, t) => sum + Number(t.dataset.visit), 0) + Math.max(0, chosen.length - 1) * transfer;
        const overTime = used > d.minutes;
        const overCount = chosen.length > d.max;

        $('[data-cap-used]').textContent = used;
        $('[data-cap-limit]').textContent = d.minutes;
        $('[data-cap-count]').textContent = chosen.length;
        $('[data-cap-max]').textContent = d.max;
        $('[data-cap-bar]').style.width = `${Math.min(100, (used / d.minutes) * 100)}%`;
        cap.classList.toggle('over', overTime || overCount);

        let msg;
        if (overCount) msg = `Maksimal ${d.max} destinasi untuk ${d.label}. Hapus ${chosen.length - d.max} destinasi atau pilih durasi lebih panjang.`;
        else if (overTime) msg = `Melebihi ${d.label} sebanyak ${used - d.minutes} menit. Kurangi destinasi atau pilih durasi lebih panjang.`;
        else if (!chosen.length) msg = 'Pilih destinasi di sebelah kanan, atau biarkan kosong agar sistem memilihkan (rule-based).';
        else msg = `Sisa ${d.minutes - used} menit — sesuai durasi. Itinerary siap di-generate.`;
        $('[data-cap-msg]').textContent = msg;

        btn.disabled = overTime || overCount;
        btn.classList.toggle('is-disabled', overTime || overCount);

        tiles.forEach((t) => {
            const idx = picks.indexOf(Number(t.dataset.pick));
            t.classList.toggle('is-picked', idx > -1);
            t.querySelector('[data-mark]').textContent = idx > -1 ? idx + 1 : '+';
        });

        inputs.innerHTML = picks.map((id) => `<input type="hidden" name="picks[]" value="${id}">`).join('');
        pickedList.innerHTML = chosen.map((t, i) => `
            <div class="row">
                <b>${i + 1}</b>
                <img src="${t.dataset.img}" alt="" onerror="this.src='/images/karang.jpg'">
                <span>${t.dataset.name.replace(/</g, '&lt;')}<br><small style="opacity:.6">±${t.dataset.visit} menit</small></span>
                <button type="button" data-unpick="${t.dataset.pick}" aria-label="Hapus">×</button>
            </div>`).join('');
    }

    tiles.forEach((t) => t.addEventListener('click', () => {
        const id = Number(t.dataset.pick);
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

    form.querySelector('[data-picker-filter]')?.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-cat]');
        if (!b) return;
        form.querySelectorAll('[data-picker-filter] button').forEach((x) => x.classList.toggle('active', x === b));
        tiles.forEach((t) => { t.hidden = b.dataset.cat !== '' && t.dataset.cat !== b.dataset.cat; });
    });

    // Lokasi pengguna sebagai titik awal pengurutan (opsional).
    let submitting = false;
    form.addEventListener('submit', (e) => {
        if (submitting) return;
        const useLoc = form.querySelector('[data-use-location]')?.checked;
        if (!useLoc || !('geolocation' in navigator)) return;
        e.preventDefault();
        submitting = true;
        btn.classList.add('is-disabled');
        btn.innerHTML = 'Mencari lokasimu…';
        const go = () => form.submit();
        navigator.geolocation.getCurrentPosition((pos) => {
            form.querySelector('[name=origin_lat]').value = pos.coords.latitude;
            form.querySelector('[name=origin_lng]').value = pos.coords.longitude;
            go();
        }, go, { timeout: 5000, maximumAge: 60000 });
    });

    render();
}
