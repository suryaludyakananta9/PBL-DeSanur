# DeSanur — Sistem Informasi Rekomendasi dan Eksplorasi Wisata di Kawasan Sanur

Proyek PBL Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Bali (Kelompok 3).
Dibangun dengan **Laravel 13 + Livewire 4 + MySQL + Tailwind CSS 4 + Leaflet.js/OpenStreetMap** sesuai dokumen SRS.

---

## 1. Menjalankan proyek

```bash
composer install
npm install
cp .env.example .env          # lalu atur DB_* (MySQL/MariaDB, database: desanur)
php artisan key:generate
php artisan migrate:fresh --seed   # PENTING: skema tabel mengikuti SRS 5.1.1
php artisan storage:link           # agar gambar yang diunggah admin tampil
npm run build                      # atau `npm run dev` saat pengembangan
php artisan serve
```

> Jika database lama sudah pernah di-migrate dengan skema sebelumnya, **wajib** jalankan
> `php artisan migrate:fresh --seed` karena kolom berubah (mis. `password_hash`, `role` enum,
> `estimated_visit_minutes`).

**Akun uji (seeder)**

| Role | Email | Password |
|---|---|---|
| Admin (satu akun utama) | admin@desanur.id | password |
| Wisatawan | wisatawan@desanur.id | password |

Tombol **Favorit** dan form **Beri Review** hanya muncul setelah login sebagai Wisatawan (SRS 5.3.2).

Pengujian otomatis: `php artisan test` (memakai SQLite in-memory, tidak menyentuh database MySQL).

### Video latar Beranda
Secara default video diambil dari Pexels (lisensi bebas pakai). Agar lebih cepat & stabil,
unduh video pantai Sanur pilihanmu lalu simpan sebagai **`public/videos/sanur-hero.mp4`** —
file lokal otomatis dipakai. Bisa juga diganti lewat `.env`: `DESANUR_HERO_VIDEO=https://...`.

---

## 2. Keterlacakan SRS → Implementasi

| ID | Kebutuhan | Implementasi |
|---|---|---|
| KF-01 | Registrasi (role default wisatawan) → pesan berhasil → halaman Login (UC-01 langkah 5–6) | `AuthController@register`, `auth/register.blade.php` |
| KF-02 | Login sesuai role | `AuthController@login` → admin ke Dashboard, wisatawan ke Beranda |
| KF-03 | Logout | `AuthController@logout` → Beranda |
| KF-04 | Explore Sanur (published, per kategori) | Livewire `App\Livewire\Public\Explore\ExploreSanur` |
| KF-05 | Smart Search & Filter (kata kunci, kategori, harga, minat) | Livewire `App\Livewire\Public\Search\SmartSearch` |
| KF-06 | Detail destinasi + peta (jika ada koordinat) | `PublicController@detail`, `pages/detail.blade.php` |
| KF-07 | Rekomendasi rule-based + alasan singkat | `App\Services\RecommendationService` |
| KF-08 | Trip Planner 3 jam / 5 jam / 1 hari + peta (marker bernomor, garis lurus, Buka di Google Maps) | `App\Services\ItineraryService`, `TripPlannerController`, `resources/js/modules/trip-map.js` |
| KF-09 | Simpan & kelola itinerary | `TravelerController` (simpan, lihat, ubah judul/urutan, hapus) |
| KF-10 | Kelola favorit | Livewire `App\Livewire\Traveler\Favorite\FavoriteButton` |
| KF-11 | Review (status pending) | `TravelerController@storeReview` |
| KF-12 | Kelola destinasi (CRUD + status + gambar + fasilitas) | `AdminController` |
| KF-13 | Kelola kategori, event & kuliner (pilihan jenis data: Kategori / Event / Kuliner) | `AdminController@categories`, `@eventKuliner`, `admin/_data-tabs.blade.php` |
| KF-14 | Moderasi review | `AdminController@reviews`, `@moderateReview` |
| KNF-01 | Password hash, akses per role, validasi server | kolom `password_hash` (cast hashed), middleware `admin` & `wisatawan` |
| KNF-05 | Transaksi DB + backup data penting | `DB::transaction`; `php artisan desanur:backup` (terjadwal harian 02.00, `routes/console.php`) |
| KNF-06 | Aturan rekomendasi terdokumentasi | **`config/desanur.php`** |
| KNF-07 | Sumber & tanggal verifikasi | `source_url`, `verified_at`; UI menandai "Estimasi — belum diverifikasi" |

**Class Diagram (SRS 4.6)**: semua operasi tersedia di model — `verifyPassword()`, `updateProfile()`, `getDetails()`, `updateStatus()`, `updateDetails()`, `createReview()`, `updateReview()`, `addFavorite()`, `removeFavorite()`, `createItinerary()`, `updateTitle()`, `addDestination()`, `removeDestination()`, `updateImage()`, serta kelas pivot `DestinationFacility` dengan `linkFacility()` / `unlinkFacility()`.

**Basis data** mengikuti SRS 5.1.1 persis: `users`, `categories`, `destinations`, `destination_images`,
`facilities`, `destination_facility`, `reviews`, `favorites`, `itineraries`, `itinerary_items`.
Event & Kuliner disimpan sebagai destinasi pada kategori *Kuliner* dan *Event dan Aktivitas Lokal*
(tanpa tabel tambahan, sesuai ERD). Zona lokasi (Sanur Utara/Tengah/Selatan) diturunkan dari latitude.

**Data awal:** 46 destinasi (44 published + 2 draft) di 5 kategori resmi. Harga, jam, dan koordinat
adalah **estimasi** — `verified_at` dikosongkan agar ditandai belum diverifikasi. Admin perlu
memverifikasi & mengisi sumber dari Dashboard.

---

## 3. Aturan bisnis (ringkas — detail di `config/desanur.php`)

**Rekomendasi (UC-07)** — filter wajib: published, punya data harga, `price_min ≤ budget`,
durasi kunjungan muat, cocok minat (jika dipilih). Skor maks 100 = minat 35 + budget 25 + durasi 20 + lokasi 20.

**Trip Planner (UC-08)** — durasi 180 / 300 / 480 menit (maks 3 / 4 / 6 destinasi), jeda transfer tetap
15 menit (bukan waktu tempuh real-time), total biaya ≤ budget, 5 jam & 1 hari memuat ≥ 1 Kuliner,
urutan nearest-neighbour garis lurus dari lokasi pengguna / destinasi pilihan pertama.
Peta (Leaflet + OpenStreetMap sebagai basemap default) hasil: marker bernomor, garis lurus 1 → 2 → 3, lokasi pengguna realtime (garis biru ke
destinasi 1), dan tombol **Buka di Google Maps** (rute lengkap dengan titik awal lokasi pengguna).

> Lokasi realtime memakai Geolocation API browser — hanya aktif di `https://` atau `http://localhost` / `127.0.0.1`.

---

## 4. Aset & kredit
- Foto: [Pexels](https://www.pexels.com) & [Wikimedia Commons](https://commons.wikimedia.org) (dirujuk via URL).
- Video Beranda: Pexels — *Traditional fishing boats at Bali beach at sunset* (Sergei Starostin).
- Peta: © OpenStreetMap contributors, basemap © CARTO.
- Desain terinspirasi tata letak situs AYANA Bali; logo & konten DeSanur orisinal.
