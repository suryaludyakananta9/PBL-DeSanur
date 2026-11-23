# Multibahasa DeSanur (hybrid)

## Ringkasan

| Lapisan | Bahasa | Cara kerja |
|---|---|---|
| Bahasa sistem | Indonesia (`id`), Inggris (`en`) | Dirender langsung oleh server, jadi tampil tanpa jeda dan tanpa penerjemah |
| Bahasa lain | Semua bahasa Google Translate | Halaman dirender dalam Inggris, lalu diterjemahkan Google Translate |

## Urutan penentuan bahasa (`App\Support\Locale::resolve`)

1. **Cookie `desanur_lang`.** Pilihan terakhir pengunjung, dari menu "Bahasa" atau fitur translate bawaan browser.
2. **Bahasa perangkat.** Diambil dari header `Accept-Language` yang dikirim browser. Bahasa pertama yang didukung sistem (id/en) yang dipakai. Jika tidak ada (misalnya perangkat berbahasa Jepang), dipakai Inggris.
3. **Bawaan.** Jika browser tidak mengirim bahasa sama sekali, dipakai `APP_LOCALE` (id).

Server mengirim header `Content-Language` dan `Vary: Accept-Language, Cookie`, sehingga cache tidak tertukar antarbahasa.

## Translate bawaan browser (`resources/js/modules/translate.js`)

Saat pengunjung menerjemahkan halaman lewat browser, browser menandai halaman. Chrome dan Edge menambahkan class `translated-ltr`/`translated-rtl` dan mengganti `<html lang>`. DeSanur memantau tanda itu lalu:

- menyimpan bahasa tujuan ke cookie `desanur_lang` (berlaku 1 tahun);
- jika bahasa tujuannya **Indonesia atau Inggris**, halaman berikutnya dirender asli oleh server;
- jika bahasa tujuannya **lain** (misalnya `ja`), halaman berikutnya dirender dalam Inggris dengan `<html lang="ja">`, lalu Google Translate menerjemahkannya otomatis. Browser tidak menerjemahkan dua kali karena halaman sudah dianggap berbahasa Jepang;
- jika pengunjung memilih "Tampilkan halaman asli", pilihan tadi dibatalkan.

Batasan: situs web tidak dapat menekan tombol translate milik browser secara langsung. Karena itu, pada halaman dan kunjungan berikutnya DeSanur memakai Google Translate (mesin yang sama dengan Chrome) untuk bahasa yang sudah diingat. Browser yang tidak memberi tanda saat menerjemahkan tidak dapat dideteksi. Untuk browser seperti itu, menu "Bahasa" tetap tersedia.

## Menambah teks baru

- **Blade/PHP:** `{{ __('Teks Indonesia') }}`, lalu tambahkan terjemahannya di `lang/en.json`. Teks Indonesia menjadi kunci, jadi halaman Indonesia tidak perlu file tambahan.
- **Jumlah (plural):** `trans_choice(':count destinasi', $n)`, dengan isi en.json `"{1} :count destination|[0,*] :count destinations"`.
- **JavaScript:** `t('Teks Indonesia', { var: 1 })` dari `modules/i18n.js`. Kamusnya dibuat di `partials/i18n-js.blade.php`, jadi tambahkan kunci baru ke daftar di file itu.
- Tes `MultiBahasaTest::test_kamus_inggris_memuat_semua_teks_antarmuka` akan gagal jika ada teks yang belum diterjemahkan.

## Konten basis data (destinasi, kategori, fasilitas)

Konten ditulis Admin dalam Bahasa Indonesia, dan struktur tabel SRS tidak berubah. Versi Inggris disimpan di `lang/en/content.php` per slug, beserta sidik teks asli (`src`).

- Jika Admin mengubah teks Indonesia, halaman Inggris otomatis menampilkan teks Indonesia terbaru, bukan terjemahan yang sudah usang.
- `php artisan desanur:content-hash` menampilkan data yang belum punya terjemahan atau yang terjemahannya usang, lengkap dengan sidik barunya.
- Ulasan wisatawan tampil apa adanya, dalam bahasa penulisnya.

## Konfigurasi

- `.env`: `APP_LOCALE=id`, `DESANUR_DETECT_LOCALE=true` (deteksi bahasa perangkat).
- `config/desanur.php`: bagian `locale`.
