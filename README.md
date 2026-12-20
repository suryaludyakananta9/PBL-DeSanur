# DeSanur: Sistem Informasi Rekomendasi dan Eksplorasi Wisata di Kawasan Sanur

Proyek PBL Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Bali (Kelompok 3).
Dibangun dengan **Laravel 13 + Livewire 4 + MySQL + Tailwind CSS 4 + Leaflet.js/OpenStreetMap** sesuai dokumen SRS.

---

## 1. Menjalankan proyek

**Kebutuhan:** PHP **8.4** atau lebih baru (Laravel 13 memakai Symfony 8 yang mewajibkan PHP ≥ 8.4.1;
PHP 8.3 tidak bisa menjalankan proyek ini), Composer 2, Node.js 20+, MySQL 8 / MariaDB 10.4+ (XAMPP 8.x memakai MariaDB 10.4; sudah diuji di 10.4.32).

```bash
composer install
npm install
cp .env.example .env          # atur DB_* (MySQL/MariaDB, database: desanur; XAMPP kadang memakai port 3307)
php artisan key:generate
php artisan migrate:fresh --seed   # PENTING: skema tabel mengikuti SRS 5.1.1
php artisan storage:link           # agar gambar yang diunggah admin tampil
npm run build                      # atau `npm run dev` saat pengembangan
php artisan desanur:media-lokal --video   # (sekali, butuh internet) salin foto & video Pexels/Wikimedia ke server sendiri
php artisan serve
php artisan schedule:work          # (opsional, terminal terpisah) menjalankan backup harian 02.00
```

Alternatif singkat: `composer setup` (install, `.env`, key, migrate + seed, storage:link, build).
Seeder hanya mengisi database yang masih kosong, jadi aman bila perintah ini terulang.

Perintah tambahan:

| Perintah | Fungsi |
|---|---|
| `php artisan desanur:media-lokal [--video]` | Unduh foto & video eksternal ke `public/media`; setelah itu situs tidak bergantung pada Pexels/Wikimedia (KNF-02) |
| `php artisan desanur:content-hash` | Cek terjemahan Inggris konten destinasi/kategori/fasilitas (`lang/en/content.php`) |
| `php artisan desanur:backup` | Backup favorit, review, itinerary ke `storage/app/backups` (KNF-05; terjadwal harian 02.00, menyimpan 14 file terbaru) |
| `php artisan desanur:restore [file.json]` | Pulihkan dari backup (default: file terbaru). Data lain tidak dihapus; id milik akun lain tidak ditimpa |
| `php artisan desanur:security-check --production` | Audit konfigurasi keamanan sebelum dipublikasikan |

> Jika database lama sudah pernah di-migrate dengan skema sebelumnya, **wajib** jalankan
> `php artisan migrate:fresh --seed` karena kolom berubah (mis. `password_hash`, `role` enum,
> `estimated_visit_minutes`).

### Backup terjadwal (KNF-05)
Jadwal harian 02.00 hanya berjalan bila *scheduler* Laravel aktif:
- Saat pengembangan: biarkan `php artisan schedule:work` berjalan di terminal terpisah.
- Windows (XAMPP): Task Scheduler → tugas tiap 1 menit yang menjalankan
  `php C:\path\ke\DeSanur\artisan schedule:run`.
- Server Linux: cron `* * * * * cd /path/ke/DeSanur && php artisan schedule:run >> /dev/null 2>&1`.

**Akun uji (seeder)**

| Role | Email | Password |
|---|---|---|
| Admin (satu akun utama) | admin@desanur.id | password |
| Wisatawan | wisatawan@desanur.id | password |

Tombol **Favorit** dan form **Beri Review** hanya muncul setelah login sebagai Wisatawan (SRS 5.3.2).

Pengujian otomatis: `php artisan test` (memakai SQLite in-memory, tidak menyentuh database MySQL).

### Foto & video
Data awal merujuk foto Pexels/Wikimedia lewat URL. Jalankan `php artisan desanur:media-lokal --video`
sekali (butuh internet) agar semua foto tersalin ke `public/media` dan video ke
**`public/videos/sanur-hero.mp4`**; file lokal otomatis dipakai. Video bisa juga diganti lewat
`.env`: `DESANUR_HERO_VIDEO=https://...`.

### Pengujian
`php artisan test` memakai SQLite in-memory (tidak menyentuh MySQL). Tes diberi kode skenario SRS BAB VI
(`SrsSkenarioTest`: UT/IT/ST, `KeamananValidasiTest`: SC/UT/ST, `StrixSecurityTest`, `MultiBahasaTest`,
`GuestQuotaTest`, `DeSanurTest`, `HeaderAkunTest`, `BackupRestoreTest`, `AuditPerbaikanTest`). Tes juga
dijalankan otomatis oleh GitHub Actions (`.github/workflows/tests.yml`) pada setiap push dan Pull Request. Selama UAT/System Testing sebagai Pengunjung, kuota tamu Rekomendasi
bisa dimatikan dengan `DESANUR_GUEST_LIMITS=false`.

---

## 2. Keterlacakan SRS → Implementasi

| ID | Kebutuhan | Implementasi |
|---|---|---|
| KF-01 | Registrasi (role default wisatawan) → pesan berhasil → halaman Login (UC-01 langkah 5–6) | `AuthController@register`, `auth/register.blade.php` |
| KF-02 | Login sesuai role | `AuthController@login` → admin ke Dashboard, wisatawan ke Beranda (atau kembali ke halaman asal, mis. Trip Planner) |
| KF-03 | Logout | `AuthController@logout` → Beranda |
| KF-04 | Explore Sanur (published, per kategori) | Livewire `App\Livewire\Public\Explore\ExploreSanur` |
| KF-05 | Smart Search & Filter (kata kunci, kategori, harga, minat) | Livewire `App\Livewire\Public\Search\SmartSearch` |
| KF-06 | Detail destinasi + peta (jika ada koordinat) | `PublicController@detail`, `pages/detail.blade.php` |
| KF-07 | Rekomendasi rule-based + alasan singkat (Pengunjung: 5 kali/hari, lihat bagian 5) | `App\Services\RecommendationService`, `App\Services\GuestQuota` |
| KF-08 | Trip Planner 3 jam / 5 jam / 1 hari + peta (marker bernomor, garis lurus, Buka di Google Maps). Generate wajib login (lihat bagian 5) | `App\Services\ItineraryService`, `TripPlannerController`, `resources/js/modules/trip-map.js` |
| KF-09 | Simpan & kelola itinerary | `TravelerController` (simpan, lihat, ubah judul/urutan, hapus) |
| KF-10 | Kelola favorit | Livewire `App\Livewire\Traveler\Favorite\FavoriteButton` |
| KF-11 | Review (status pending) | `TravelerController@storeReview` |
| KF-12 | Kelola destinasi (CRUD + status + gambar + fasilitas) | `AdminController` |
| KF-13 | Kelola kategori, event & kuliner (pilihan jenis data: Kategori / Event / Kuliner) | `AdminController@categories`, `@eventKuliner`, `admin/_data-tabs.blade.php` |
| KF-14 | Moderasi review | `AdminController@reviews`, `@moderateReview` |
| KNF-01 | Password hash, akses per role, validasi server | kolom `password_hash` (cast hashed), middleware `admin` & `wisatawan` |
| KNF-05 | Transaksi DB + backup & pemulihan data penting | `DB::transaction`; `php artisan desanur:backup` (terjadwal harian 02.00, `routes/console.php`), `php artisan desanur:restore` |
| KNF-06 | Aturan rekomendasi terdokumentasi | **`config/desanur.php`** |
| KNF-07 | Sumber & tanggal verifikasi | `source_url`, `verified_at`; UI menandai "Estimasi, belum diverifikasi" |

**Class Diagram (SRS 4.6)**: semua operasi tersedia di model: `verifyPassword()`, `updateProfile()`, `getDetails()`, `updateStatus()`, `updateDetails()`, `createReview()`, `updateReview()`, `addFavorite()`, `removeFavorite()`, `createItinerary()`, `updateTitle()`, `addDestination()`, `removeDestination()`, `updateImage()`, serta kelas pivot `DestinationFacility` dengan `linkFacility()` / `unlinkFacility()`.

**Basis data** mengikuti SRS 5.1.1 persis: `users`, `categories`, `destinations`, `destination_images`,
`facilities`, `destination_facility`, `reviews`, `favorites`, `itineraries`, `itinerary_items`.
Event & Kuliner disimpan sebagai destinasi pada kategori *Kuliner* dan *Event dan Aktivitas Lokal*
(tanpa tabel tambahan, sesuai ERD). Zona lokasi (Sanur Utara/Tengah/Selatan) diturunkan dari latitude.

**Data awal:** 46 destinasi (44 published + 2 draft) di 5 kategori resmi. Harga, jam, dan koordinat
adalah **estimasi**: `verified_at` dan `source_url` dikosongkan agar ditandai belum diverifikasi.
**Wajib sebelum pengujian NF-08:** tim memverifikasi setiap destinasi lalu mengisi URL sumber dan
mencentang "Data sudah diverifikasi" (Admin → Kelola Destinasi → filter *Belum diverifikasi*), dan
memindahkan hasilnya ke seeder.

---

## 3. Aturan bisnis (ringkas: detail di `config/desanur.php`)

**Rekomendasi (UC-07)**: filter wajib: published, punya data harga, `price_min ≤ budget`,
durasi kunjungan muat, cocok minat (jika dipilih). Skor maks 100 = minat 35 + budget 25 + durasi 20 + lokasi 20.

**Trip Planner (UC-08)**: durasi 180 / 300 / 480 menit (maks 3 / 4 / 6 destinasi), jeda transfer tetap
15 menit (bukan waktu tempuh real-time), total biaya ≤ budget, 5 jam & 1 hari memuat ≥ 1 Kuliner,
urutan nearest-neighbour garis lurus dari lokasi pengguna / destinasi pilihan pertama.
Peta (Leaflet + OpenStreetMap sebagai basemap default) hasil: marker bernomor, garis lurus 1 → 2 → 3, lokasi pengguna realtime (garis biru ke
destinasi 1), dan tombol **Buka di Google Maps** (rute lengkap dengan titik awal lokasi pengguna).

> Lokasi realtime memakai Geolocation API browser: hanya aktif di `https://` atau `http://localhost` / `127.0.0.1`.

---

## 4. Aset & kredit
- Foto: [Pexels](https://www.pexels.com) & [Wikimedia Commons](https://commons.wikimedia.org) (dirujuk via URL; salinan lokal lewat `desanur:media-lokal`).
- Video Beranda: Pexels: *Traditional fishing boats at Bali beach at sunset* (Sergei Starostin).
- Peta: © OpenStreetMap contributors, basemap © CARTO.
- Desain terinspirasi tata letak situs AYANA Bali; logo & konten DeSanur orisinal.

## Keamanan

Pertahanan DeSanur dipetakan ke seluruh kelas kerentanan yang diuji Strix (SQLi, XSS, CSRF, IDOR, BFLA,
mass assignment, open redirect, header injection, upload berbahaya, brute force, dll.).
Penjelasan lengkap, daftar periksa produksi, dan cara menjalankan Strix: [docs/KEAMANAN-STRIX.md](docs/KEAMANAN-STRIX.md).

```bash
php artisan desanur:security-check --production   # audit konfigurasi sebelum dipublikasikan
php artisan test --filter=StrixSecurityTest       # tes keamanan per kelas serangan
composer security                                 # composer audit + security-check + tes keamanan
```

## 5. Perubahan di luar SRS revisi 1 (perlu dicatat di SRS berikutnya)

| Perubahan | Lokasi kode | Bagian SRS terdampak |
|---|---|---|
| Generate Trip Planner wajib login (form & pilihan destinasi tetap publik; setelah login trip langsung disusun) | `routes/web.php`, `TripPlannerController` | KF-08, UC-08, Gambar 14 & 28, Tabel 37, ST-17, ST-19, IT-06, UAT-03 |
| Kuota Pengunjung untuk Rekomendasi (5/hari/browser, 60/hari/IP) | `GuestQuota`, `config/desanur.php` | KF-07, UC-07, Gambar 13 & 27 |
| Multibahasa: Indonesia & Inggris asli (deteksi bahasa perangkat) + bahasa lain via Google Translate, translate browser diingat | `App\Support\Locale`, `lang/`, `docs/MULTIBAHASA.md` | KNF baru, Tabel 37/sitemap (menu Bahasa), arsitektur (Google Translate) |
| Keamanan berlapis (firewall, CSP, rate limit, log keamanan, password kuat) | `docs/KEAMANAN-STRIX.md` | KNF-01, Tabel 45 |
| Hapus destinasi ditolak bila dipakai itinerary; kategori resmi tidak bisa dihapus/diganti slug; satu review pending per destinasi | `AdminController`, `CategoryRequest`, `TravelerController` | UC-11, UC-12, UC-13 (alternative flow), ST-31 |
| Batas Trip Planner: maks. 10 pilihan, 3/4/6 destinasi per durasi | `config/desanur.php` | UC-08 special requirements |
| Menu akun di header (avatar + kartu menu: Favorit, Itinerary Saya, Profil, Logout) dan angka notifikasi itinerary baru di avatar. Waktu terakhir dilihat disimpan di cache (`CACHE_STORE=database`), tanpa kolom baru; `php artisan cache:clear` / `optimize:clear` mengosongkan notifikasi | `layouts/app.blade.php`, `App\Support\ItineraryBadge`, `resources/js/modules/account-menu.js` | Tabel 37/sitemap (navigasi Wisatawan), UC-09 |
| Destinasi yang dijadikan draft setelah tersimpan di itinerary tetap tampil di itinerary pemiliknya dengan tanda "Tidak tersedia lagi" (tanpa tautan Detail) | `pages/planner-result.blade.php`, `pages/itineraries.blade.php` | UC-09, UC-12 (alternative flow) |
| Pemulihan backup (`desanur:restore`) | `app/Console/Commands/Restore.php` | KNF-05 |


---

## Dokumen & desain

| Dokumen | Tautan |
|---|---|
| Activity & Sequence Diagram (draw.io, SRS 4.4–4.5) | https://drive.google.com/file/d/10i27ntg40_1It_TjserTZ5fbXED7iwC5/view?usp=sharing |
| Wireframe & Prototype (Figma, SRS 5.3) | https://www.figma.com/design/DlZjuYz5ePElzblEQJZ6aF/Wireframe-Prototype-DeSanur |

## Hosting (demo publik): Vercel + Supabase

Aplikasi berjalan di **Vercel Container Runtime** (paket Hobby gratis) memakai `Dockerfile.vercel`,
dengan database **Supabase (PostgreSQL)**. Semua tes juga lulus di PostgreSQL.

1. Supabase → New project (region Singapore) → **Connect** → salin *Session pooler* (host, port 5432, user `postgres.<ref>`, password).
2. Vercel → Add New → Project → import repo ini (Framework: *Container*, terbaca dari `vercel.json`).
3. Environment Variables: `APP_KEY` (dari `php artisan key:generate --show`), `APP_URL` (alamat vercel.app),
   `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD`, `DESANUR_ADMIN_PASSWORD`.
   Opsional tapi disarankan: `GOOGLE_PLACES_API_KEY` agar tempat yang belum punya foto sendiri menampilkan foto asli
   dari Google Maps (lihat bagian di bawah).
4. Deploy. Saat instance pertama menyala, `docker/vercel-start.sh` menjalankan migrate + seeder ke Supabase.

Catatan: disk di Vercel tidak permanen. Foto destinasi yang diunggah lewat form Admin bisa hilang; unggah foto ke
bucket publik Supabase Storage lalu tempel URL-nya di kolom URL gambar pada form Admin.
Pratinjau tautan (WhatsApp/LinkedIn) memakai Open Graph di `layouts/app.blade.php` dan `public/images/og-desanur.jpg`.

## Foto asli dari Google Maps (Places API)

Tempat tanpa foto tim/Wikimedia mengambil foto asli lewat Places API (New) resmi: gambar tidak disalin ke server,
browser diarahkan ke CDN Google, dan nama fotografer selalu tampil ("Foto: Nama · Google Maps").
1. console.cloud.google.com → buat project → aktifkan **Places API (New)** → Billing (perlu kartu; ada kuota gratis bulanan).
2. Credentials → Create API key → batasi ke *Places API (New)* saja.
3. Isi `GOOGLE_PLACES_API_KEY` di `.env` (lokal) dan di Environment Variables Vercel. Tanpa kunci: tampil "Foto asli menyusul".

## Sumber foto destinasi

Foto lokasi asli diambil dari Wikimedia Commons (lisensi CC/Public domain, kredit di `config/desanur.php` dan
tampil di halaman detail). Tempat usaha (kafe, spa, operator wisata) memakai foto Pexels berlabel
**"Foto ilustrasi"** sampai tim mengunggah foto sendiri lewat menu Admin → Destinasi → Gambar.
