<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Facility;
use App\Support\Content;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Cek terjemahan Inggris konten (lang/en/content.php) terhadap teks Indonesia di basis data.
 * Menampilkan data yang belum punya terjemahan atau terjemahannya usang karena teks Indonesia
 * sudah diubah Admin, lengkap dengan sidik ("src") baru yang perlu ditulis.
 */
class ContentHash extends Command
{
    protected $signature = 'desanur:content-hash';

    protected $description = 'Cek terjemahan Inggris konten destinasi/kategori/fasilitas (lang/en/content.php)';

    public function handle(): int
    {
        $rows = [];
        $check = function (string $group, string $key, string $field, ?string $text) use (&$rows) {
            if ($text === null || $text === '') {
                return;
            }
            $entry = trans("content.$group.$key", [], 'en');
            $hash = Content::hash($text);
            $status = ! is_array($entry) || ! isset($entry[$field]) ? 'belum ada'
                : (($entry['src'][$field] ?? null) === $hash ? null : 'usang');
            if ($status) {
                $rows[] = [$group, $key, $field, $status, $hash, Str::limit($text, 60)];
            }
        };

        foreach (Destination::orderBy('id')->get() as $d) {
            $check('destinations', $d->slug, 'name', $d->name);
            $check('destinations', $d->slug, 'description', $d->description);
        }
        foreach (Category::orderBy('id')->get() as $c) {
            $check('categories', $c->slug, 'name', $c->name);
            $check('categories', $c->slug, 'description', $c->description);
        }
        foreach (Facility::orderBy('id')->get() as $f) {
            $check('facilities', Str::slug($f->name), 'name', $f->name);
            $check('facilities', Str::slug($f->name), 'description', $f->description);
        }

        if (! $rows) {
            $this->info('Semua konten sudah memiliki terjemahan Inggris yang mutakhir.');

            return self::SUCCESS;
        }
        $this->table(['Grup', 'Kunci', 'Kolom', 'Status', 'src baru', 'Teks Indonesia'], $rows);
        $this->line('Perbarui teks Inggris dan nilai src di lang/en/content.php. Sampai saat itu halaman Inggris menampilkan teks Indonesia.');

        return self::SUCCESS;
    }
}
