# Panduan kerja tim DeSanur

## Git workflow
- `main`: versi stabil yang sudah diuji.
- `feature/<nama-fitur>`: pekerjaan masing-masing anggota (contoh: `feature/srs-redesign-trip-planner`).
- Buat Pull Request dari feature branch ke `main`. Merge hanya setelah tes GitHub Actions hijau dan direview integrator.
- Bila tim memutuskan memakai branch integrasi `develop`, buat dulu dari `main` (`git switch -c develop main && git push -u origin develop`), lalu arahkan Pull Request ke `develop`.

## Aturan kolaborasi
1. Tarik perubahan terbaru dari `main` sebelum mulai (`git pull origin main`).
2. Jangan commit `.env`, `vendor/`, `node_modules/`, `public/build/`, atau file backup di `storage/app/backups`.
3. Koordinasikan perubahan migration dan relasi database: skema harus tetap sesuai SRS 5.1.1.
4. Hindari mengubah file bersama tanpa komunikasi.
5. Setiap fitur harus lulus tes sebelum Pull Request (lihat di bawah).
6. Tentukan satu integrator untuk review dan merge.

## Sebelum membuat Pull Request
```bash
php artisan test            # seluruh tes (SQLite in-memory, tidak menyentuh MySQL)
vendor/bin/pint             # rapikan gaya kode PHP sesuai standar Laravel
npm run build               # pastikan aset CSS/JS bisa dibangun
```
Teks baru yang tampil ke pengguna ditulis dengan `__('teks Indonesia')` dan terjemahan Inggrisnya
ditambahkan di `lang/en.json` (dicek otomatis oleh `MultiBahasaTest`). Lihat `docs/MULTIBAHASA.md`.

## Pembagian modul contoh
- Authentication dan profil.
- Explore, pencarian, detail destinasi.
- Rekomendasi, Trip Planner, favorit, itinerary, review.
- Admin dashboard, pengelolaan data, moderasi review.

Sesuaikan pembagian dengan jumlah anggota tim.
