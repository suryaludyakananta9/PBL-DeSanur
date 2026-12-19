<?php

namespace App\Console\Commands;

use App\Models\Destination;
use App\Support\FotoLokal;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Pasang foto asli tim (public/images/destinasi/<slug>-N.jpg) ke destinasi yang sudah ada di database,
 * tanpa migrate:fresh. Destinasi yang belum punya foto lokal tidak diubah.
 */
class FotoLokalSync extends Command
{
    protected $signature = 'desanur:foto-lokal';

    protected $description = 'Ganti foto destinasi dengan foto asli tim dari public/images/destinasi';

    public function handle(): int
    {
        $updated = 0;
        foreach (Destination::with('images')->get() as $destination) {
            $paths = FotoLokal::forSlug($destination->slug);
            if ($paths === [] || $destination->images->pluck('image_path')->values()->all() === $paths) {
                continue;
            }
            $destination->images()->delete();
            foreach ($paths as $i => $path) {
                $destination->images()->create([
                    'image_path' => $path, 'alt_text' => Str::limit($destination->name.', Sanur, Bali', 150, ''), 'sort_order' => $i,
                ]);
            }
            $this->line("✓ {$destination->name}: ".count($paths).' foto');
            $updated++;
        }
        $this->info($updated ? "{$updated} destinasi memakai foto asli tim." : 'Belum ada foto baru di public/images/destinasi.');

        return self::SUCCESS;
    }
}
