# Keamanan DeSanur berdasarkan Strix

Dokumen ini memetakan **setiap kelas kerentanan yang diuji Strix** (`strix/skills/vulnerabilities/*.md`, Strix v1.7.1)
ke pertahanan yang dibangun di DeSanur, file kodenya, dan tes yang membuktikannya.
Seluruh pertahanan berada di bawah **KNF-01 Keamanan** SRS, sehingga SRS tidak perlu diubah.

Status:
- **Diterapkan**: ada kode pertahanan + tes otomatis.
- **Tidak berlaku**: DeSanur tidak memiliki fitur/teknologi yang diserang (dijelaskan alasannya, beserta penjaga agar tetap tidak berlaku).
- **Server**: harus diatur di server/hosting saat dipublikasikan (bukan di kode Laravel).

---

## 1. Arsitektur lapisan keamanan

Urutan satu permintaan HTTP melewati pertahanan:

```
Browser
  │  CSP ber-nonce, X-Frame-Options, COOP, nosniff (SecurityHeaders)
  ▼
RequestFirewall (global, sebelum routing)
  │  tolak: header override, request smuggling, null byte, UTF-8 rusak, input terlalu panjang/dalam/banyak
  │  catat: pola SQLi, XSS, path traversal, SSTI, command injection, SSRF
  ▼
TrustHosts + TrustProxies       → Host palsu & X-Forwarded-For palsu tidak dipercaya
PreventRequestForgery (CSRF)    → token + pemeriksaan Origin / Sec-Fetch-Site
throttle:global + limiter khusus → login, registrasi, review, favorit, itinerary, Trip Planner, admin
auth / admin / wisatawan         → otorisasi per role (BFLA)
FormRequest + Rules              → validasi server untuk setiap input
Policy (ItineraryPolicy)         → otorisasi per objek (IDOR)
Eloquent (query ber-parameter)   → SQL injection
Blade {{ }} (escape otomatis)    → XSS
  ▼
SafeRedirects                    → tidak ada redirect ke situs lain
PreventBackHistory               → halaman personal tidak dicache (SC-08)
SecurityLog                      → storage/logs/security-YYYY-MM-DD.log (OWASP A09)
```

Konfigurasi terpusat: `config/security.php` dan bagian "Keamanan DeSanur" di `.env.example`.

---

## 2. Pemetaan 30 skill kerentanan Strix (+3 pemeriksaan tambahan)

| # | Skill Strix | Status | Pertahanan di DeSanur | File utama | Tes |
|---|---|---|---|---|---|
| 1 | `sql_injection` | Diterapkan | Semua query lewat Eloquent/Query Builder (parameter binding). Tidak ada `whereRaw`/`DB::raw` berisi input pengguna (hanya 2 ekspresi konstan). Nilai kategori/urutan/minat dari URL disaring ke daftar resmi sebelum dipakai. Parameter ID di URL hanya angka (`Route::patterns`). Firewall mencatat pola `UNION SELECT`, `SLEEP(`, `' OR 1=1`. | `app/Livewire/Public/Search/SmartSearch.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/RequestFirewall.php` | `StrixSecurityTest::test_sql_injection_*`, `KeamananValidasiTest::test_sc04_*` |
| 2 | `nosql_injection` | Tidak berlaku | DeSanur memakai MySQL/SQLite, tidak ada MongoDB/Redis query dari input. Input berbentuk array (`email[$ne]=`) ditolak validasi tipe `string`. | `app/Http/Requests/*` | `test_sc03_*` |
| 3 | `query_language_injection` | Tidak berlaku | Tidak ada LDAP, XPath, JSONPath, OData, Lucene, Cypher. | - | - |
| 4 | `xss` | Diterapkan | Blade `{{ }}` selalu meng-escape. **CSP ber-nonce**: skrip inline tanpa nonce, atribut `onerror=`/`onclick=`, `<object>`, dan `<base>` diblokir; tanpa `unsafe-inline`/`unsafe-eval` pada skrip. Livewire mode `csp_safe` (tanpa `eval`). JavaScript yang membangun HTML (peta, Trip Planner) meng-escape semua data (`esc()`). URL yang disimpan admin hanya `http/https` (`javascript:`/`data:` ditolak). JSON di halaman memakai `JSON_HEX_TAG`. Nama pengguna tidak boleh berisi tag. | `app/Support/Security/ContentSecurityPolicy.php`, `app/Http/Middleware/SecurityHeaders.php`, `config/livewire.php`, `app/Rules/SafeUrl.php`, `resources/js/modules/planner.js`, `trip-map.js` | `test_xss_tersimpan_dan_csp_ber_nonce`, `test_sc05_*` |
| 5 | `csrf` | Diterapkan | Token CSRF di setiap form + `PreventRequestForgery` Laravel 13 (cek Origin/Sec-Fetch-Site). Cookie sesi `HttpOnly` + `SameSite=Lax`. Tidak ada GET yang mengubah data (logout = POST). Login/logout CSRF tertutup karena keduanya POST ber-token. | `bootstrap/app.php`, `config/session.php` | `test_csrf_form_tanpa_token_ditolak` (419) |
| 6 | `idor` | Diterapkan | `ItineraryPolicy`: hanya pemilik yang dapat melihat/mengubah/menghapus itinerary (admin pun tidak). Favorit & review selalu memakai `auth()->id()`, bukan ID dari form. Item itinerary hanya boleh destinasi published (atau yang sudah ada di itinerary itu). Gambar diubah lewat relasi destinasi (`$destination->images()->whereKey()`). | `app/Policies/ItineraryPolicy.php`, `app/Http/Requests/Traveler/UpdateItineraryRequest.php` | `test_idor_objek_milik_pengguna_lain`, `test_sc07_*` |
| 7 | `broken_function_level_authorization` | Diterapkan | Middleware `auth` + `admin` / `wisatawan` di grup route; FormRequest admin juga memeriksa `isAdmin()` (pertahanan ganda). Header `X-HTTP-Method-Override`, `X-Original-URL`, `X-Rewrite-URL` ditolak (400). | `routes/admin.php`, `routes/traveler.php`, `app/Http/Middleware/AdminMiddleware.php`, `RequestFirewall.php` | `test_bfla_aksi_admin_dan_method_override`, `test_sc02_*` |
| 8 | `mass_assignment` | Diterapkan | Controller hanya memakai `$request->validated()`, tidak pernah `$request->all()`. Kolom `role` **dikeluarkan dari `$fillable`** dan default `wisatawan`; seeder memakai `forceFill`. Status review selalu `pending` dari kode, bukan dari input. | `app/Models/User.php`, `app/Http/Controllers/*` | `test_mass_assignment_field_terlarang_diabaikan` |
| 9 | `business_logic` | Diterapkan | Batas nilai di `config/desanur.php -> validation`: budget 0–100 juta, rating 1–5, durasi kunjungan 15–600 menit, maksimal 10 destinasi pilihan, koordinat di kawasan Sanur, total waktu itinerary ≤ durasi trip, satu review pending per destinasi, kategori resmi tidak bisa dihapus. | `app/Http/Requests/**` | `test_business_logic_*`, `KeamananValidasiTest` |
| 10 | `race_conditions` | Diterapkan | Kunci atomik `Cache::lock` saat kirim review & simpan itinerary; draft Trip Planner hanya bisa disimpan sekali. Indeks unik `favorites(user_id, destination_id)`. Transaksi DB untuk penulisan penting (KNF-05). | `TravelerController.php`, migrasi favorites | `test_race_condition_review_ganda_terkunci` |
| 11 | `open_redirect` | Diterapkan | `SafeRedirects` memeriksa SETIAP redirect server: hanya host aplikasi; `//evil.com`, `javascript:`, `https://user@evil.com` diganti ke Beranda (melindungi `redirect()->back()` yang membaca header Referer dan `intended()`). `.htaccess` tidak meneruskan `//evil.com/`. Link 419 "kembali" diperiksa. | `app/Http/Middleware/SafeRedirects.php`, `public/.htaccess`, `errors/419.blade.php` | `test_open_redirect_diblokir` |
| 12 | `header_injection` | Diterapkan | `TrustHosts` (Host harus sama dengan APP_URL di luar mode local), `TrustProxies` hanya dari `TRUSTED_PROXIES`, sehingga `X-Forwarded-For` palsu tidak bisa mengakali pembatasan login. Header respons dibuat Symfony (CRLF ditolak). Halaman personal `Cache-Control: no-store, private` (cache poisoning/deception). | `bootstrap/app.php`, `PreventBackHistory.php` | `test_header_injection_dan_host_palsu`, `test_sc08_*` |
| 13 | `http_request_smuggling` | Diterapkan + Server | Firewall menolak `Content-Length` ganda/berbeda atau `Content-Length` bersama `Transfer-Encoding`. `.htaccess` hanya menerima method yang dipakai. Di server: pakai satu web server (Apache/Nginx) versi terbaru, jangan pasang proxy berlapis yang berbeda parser. | `RequestFirewall.php`, `public/.htaccess` | `test_header_injection_*` |
| 14 | `path_traversal_lfi_rfi` | Diterapkan | Tidak ada `include`/`file_get_contents` dari input. Slug hanya `[A-Za-z0-9-]`, ID hanya angka. Byte NULL ditolak (400). Hapus gambar hanya di dalam `storage/destinations/` dan tanpa `..`. Nama file unggahan UUID. | `RequestFirewall.php`, `AdminController::deleteImageFile`, `routes/web.php` | `test_path_traversal_dan_null_byte` |
| 15 | `insecure_file_uploads` | Diterapkan | Jenis file dari isi (magic bytes), hanya JPG/PNG/WEBP, maks 3 MB, min 300×200, maks 40 MP (image bomb). **Gambar dibuat ulang dengan GD** → kode tersembunyi (polyglot) & metadata EXIF/GPS terbuang. Nama acak UUID. Folder unggahan tidak menjalankan PHP (`storage/app/public/.htaccess`). SVG/HTML ditolak. | `app/Support/Security/ImageSanitizer.php`, `DestinationRequest.php`, `storage/app/public/.htaccess` | `test_unggahan_file_berbahaya` |
| 16 | `xxe` | Tidak berlaku | DeSanur tidak menerima/membaca XML (tidak ada `simplexml`, `DOMDocument`, unggahan SVG/DOCX). Tes memastikan tidak ada parser XML di kode. | - | `test_tidak_ada_sink_server_side_berbahaya` |
| 17 | `ssrf` | Tidak berlaku (dijaga) | Server tidak pernah mengambil URL dari input: URL gambar hanya disimpan sebagai teks `src` dan dimuat oleh browser. Tes memastikan tidak ada `Http::get`, `curl_exec`, `file_get_contents(url)`. Firewall mencatat percobaan `169.254.169.254`, `gopher://`. | `RequestFirewall.php` | `test_tidak_ada_sink_*` |
| 18 | `rce` / 19 `argument_injection` | Tidak berlaku (dijaga) | Tidak ada `exec`, `shell_exec`, `system`, `proc_open`, `eval` di kode aplikasi. | - | `test_tidak_ada_sink_*` |
| 20 | `ssti` | Tidak berlaku (dijaga) | Template Blade tidak pernah dibuat dari input (`Blade::render` tidak dipakai). Ekspresi `{{7*7}}` dari pengguna tampil apa adanya. | - | `test_tidak_ada_sink_*` |
| 21 | `insecure_deserialization` | Tidak berlaku (dijaga) | Tidak ada `unserialize()` input. Sesi disimpan di database dan cookie dienkripsi `APP_KEY` (`SESSION_ENCRYPT=true`). **Rahasiakan APP_KEY**: bocornya APP_KEY = celah deserialisasi Laravel. | `config/session.php`, `.env.example` | `desanur:security-check` |
| 22 | `authentication_jwt` | Diterapkan (sesi) | DeSanur memakai sesi, bukan JWT. Sesi baru setelah login (anti session fixation), dihancurkan saat logout, sesi lain diakhiri saat ganti password/email, masa sesi 120 menit, cookie Secure di HTTPS. | `AuthController.php`, `TravelerController::updateProfile` | `test_sesi_aman_setelah_ganti_password`, `test_kf03_*` |
| 23 | `weak_password_detection` | Diterapkan | Minimal 8 (SRS), maksimal 64 (NIST). Tolak password umum (`resources/data/common-passwords.txt`, termasuk pola Indonesia), urutan/berulang, dan yang memuat nama/email. Opsional cek password bocor (HIBP). **Login dibatasi 3 lapis**: 5×/menit per email+IP, 10×/15 menit per email (lintas IP), 30×/15 menit per IP (credential stuffing). Pesan gagal sama untuk email tak terdaftar/password salah. **Tidak ada kredensial bawaan di server**: password seeder `password` hanya di mode local; di server dari `DESANUR_ADMIN_PASSWORD` atau acak. Info akun uji di halaman login hanya tampil di mode local. | `app/Rules/StrongPassword.php`, `LoginRequest.php`, `DatabaseSeeder.php` | `test_password_lemah_dan_brute_force`, `test_login_*` |
| 24 | `information_disclosure` | Diterapkan + Server | Halaman error sendiri (400/403/404/419/429/500/503) tanpa jejak teknis. `X-Powered-By` dihapus. Hash password `$hidden`. Kredensial uji disembunyikan. `.htaccess` menolak `.env`, `.git`, file cadangan, `composer.json`, source map. `Referrer-Policy`. Wajib di server: `APP_DEBUG=false`. | `resources/views/errors/*`, `public/.htaccess`, `SecurityHeaders.php` | `test_information_disclosure` |
| 25 | `semantic_confusion` | Diterapkan | Email dinormalisasi (trim + huruf kecil) di registrasi, login, profil; email non-ASCII (homoglyph/IDN) ditolak sehingga tidak ada dua akun "kembar". Koma desimal pada koordinat dinormalisasi. Format angka budget ("150.000") dinormalisasi sebelum validasi. | `RegisterRequest.php`, `LoginRequest.php`, `DestinationRequest.php` | `test_login_email_tidak_peka_huruf_besar` |
| 26 | `browser_security` | Diterapkan | `Cross-Origin-Opener-Policy: same-origin`, `X-Frame-Options` + `frame-ancestors 'self'` (clickjacking), semua `target="_blank"` memakai `rel="noopener noreferrer"`, `Permissions-Policy` (kamera/mikrofon mati, lokasi hanya situs sendiri). Tidak ada `postMessage` listener. | `SecurityHeaders.php`, view admin | `test_header_keamanan_terpasang` |
| 27 | `prototype_pollution` | Tidak berlaku (dijaga) | JavaScript DeSanur tidak menggabungkan objek dari input (tidak ada deep merge dari URL/JSON pengguna). | `resources/js/**` | tinjauan kode |
| 28 | `subdomain_takeover` | Server | Bukan kode aplikasi. Saat memakai domain: hapus record DNS (CNAME) yang menunjuk layanan yang sudah tidak dipakai. | - | - |
| 29 | `llm_prompt_injection` / 30 `agentic_system_security` | Tidak berlaku | DeSanur tidak memakai LLM/AI agent. Rekomendasi adalah rule-based (SRS). | - | - |
| +1 | `dependency_cve_scanning` (skill custom Strix) | Diterapkan | Jalankan `composer audit` dan `npm audit` sebelum rilis (lihat bagian 5). | `composer.json` | - |
| +2 | Clickjacking / CORS (bagian `csrf`, `browser_security`) | Diterapkan | Tidak ada endpoint CORS (`config/cors.php` hanya `api/*`, DeSanur tidak punya API). Halaman tidak bisa di-iframe situs lain. | `SecurityHeaders.php` | `test_header_keamanan_terpasang` |
| +3 | Logging (OWASP A09) | Diterapkan | Log terpisah `storage/logs/security-*.log` (disimpan 90 hari): login berhasil/gagal, lockout, 403, 405, 419, 429, permintaan diblokir firewall, pola serangan, redirect diblokir, pelanggaran CSP, ganti password. Password/token tidak pernah dicatat. | `app/Support/Security/SecurityLog.php`, `config/logging.php` | `test_peristiwa_keamanan_tercatat` |

---

## 3. OWASP Top 10:2025 (dipakai skill `owasp-top-10-testing` Strix)

| Kategori | Cakupan DeSanur |
|---|---|
| A01 Broken Access Control (+SSRF) | Middleware role, ItineraryPolicy, Route patterns, tanpa fetch URL server |
| A02 Security Misconfiguration | Header keamanan, CSP, halaman error, `.htaccess`, `php artisan desanur:security-check` |
| A03 Software Supply Chain | `composer audit`, `npm audit`, lockfile di repo |
| A04 Cryptographic Failures | bcrypt (BCRYPT_ROUNDS=12), sesi terenkripsi, cookie Secure + HSTS di HTTPS |
| A05 Injection | Eloquent, Blade escape, CSP, validasi server |
| A06 Insecure Design | Aturan bisnis SRS divalidasi di server + lock anti race |
| A07 Authentication Failures | Password kuat, pembatasan 3 lapis, sesi aman, tanpa kredensial bawaan |
| A08 Software/Data Integrity | Tanpa deserialisasi input, APP_KEY rahasia, gambar dibuat ulang |
| A09 Logging & Alerting | Log keamanan terpisah |
| A10 Exceptional Conditions | Gagal tertutup (fail closed): firewall 400, 419/429/403 dengan halaman jelas, log tidak menggagalkan aplikasi |

---

## 4. Daftar periksa sebelum dipublikasikan

Jalankan:

```bash
php artisan desanur:security-check --production
```

Perintah keluar dengan kode 1 bila ada pemeriksaan wajib yang gagal. Setelan `.env` server:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-desanur
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CSP_MODE=enforce
CACHE_STORE=database
DESANUR_ADMIN_PASSWORD=<password panjang & unik>
LOG_LEVEL=warning
```

Lalu: `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`,
pastikan document root web server = folder `public/`, dan HTTPS aktif.

---

## 5. Pengujian

```bash
php artisan test                                  # semua tes (fungsional + keamanan)
php artisan test --filter=StrixSecurityTest       # tes per kelas serangan Strix
php artisan test --filter=KeamananValidasiTest    # tes SC-01–SC-08 & validasi SRS
composer audit                                    # kerentanan paket PHP
npm audit --audit-level=high                      # kerentanan paket JavaScript
```

### Menjalankan Strix terhadap DeSanur (opsional)

Strix membutuhkan Docker dan kunci API LLM (lihat `skills/penetration-testing-with-strix` di Strix):

```bash
pipx install strix-agent
export STRIX_LLM="<model LiteLLM>"
export LLM_API_KEY="<kunci API>"

# kode sumber + aplikasi yang sedang berjalan (cakupan terbaik)
strix -n -t ./ -t http://127.0.0.1:8000 --scan-mode deep --max-budget 10 \
  --instruction "OWASP Top 10:2025. Akun: wisatawan@desanur.id / password (wisatawan), admin@desanur.id / password (admin), buat satu akun wisatawan kedua lewat /registrasi untuk uji IDOR."
```

Strix memasang folder target sebagai **writable**: jalankan pada salinan bersih, bukan folder kerja yang belum di-commit.

---

## 6. Kalau fitur terjemahan berhenti bekerja

Google Translate memuat skrip dari domain Google yang sudah diizinkan di CSP.
Bila Google mengubah domainnya dan terjemahan berhenti:

1. Ubah `.env`: `CSP_MODE=report` (CSP hanya melapor, tidak memblokir), lalu `php artisan config:clear`.
2. Buka situs, lalu lihat `storage/logs/security-*.log` bagian `csp_violation` untuk melihat domain yang diblokir.
3. Tambahkan domain itu ke `config/security.php -> csp.hosts.translate`, lalu kembalikan `CSP_MODE=enforce`.
