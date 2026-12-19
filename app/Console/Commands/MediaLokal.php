<?php

namespace App\Console\Commands;

use App\Models\DestinationImage;
use App\Support\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Unduh semua foto & video eksternal (Pexels / Wikimedia) ke public/media agar situs tidak
 * bergantung pada server pihak ketiga (KNF-02: halaman cepat; demo tetap jalan saat situs
 * sumber diblokir). File lokal otomatis dipakai oleh App\Support\Media::url().
 */
class MediaLokal extends Command
{
    protected $signature = 'desanur:media-lokal {--video : Ikut mengunduh video latar Beranda (puluhan MB)} {--force : Unduh ulang walau file sudah ada}';

    protected $description = 'Unduh foto & video eksternal ke server sendiri (public/media)';

    public function handle(): int
    {
        $urls = collect()
            ->merge(config('desanur.page_images', []))
            ->merge(config('desanur.category_images', []))
            ->push(config('desanur.hero_poster'))
            ->merge(DestinationImage::pluck('image_path'))
            ->filter(fn ($u) => is_string($u) && Media::isExternal($u))
            ->unique()->values();

        if (! is_dir(public_path(Media::DIR))) {
            mkdir(public_path(Media::DIR), 0755, true);
        }

        $ok = $skip = $fail = 0;
        $bar = $this->output->createProgressBar($urls->count());
        foreach ($urls as $url) {
            $bar->advance();
            $target = public_path(Media::localPath($url));
            if (is_file($target) && ! $this->option('force')) {
                $skip++;

                continue;
            }
            try {
                $response = Http::timeout(30)->withHeaders(['User-Agent' => 'DeSanur/1.0 (PBL Politeknik Negeri Bali)'])->get($url);
                $body = $response->body();
                // Hanya gambar asli (bukan halaman HTML/error) yang disimpan; maksimal 8 MB.
                if (! $response->successful() || strlen($body) > 8 * 1024 * 1024 || @getimagesizefromstring($body) === false) {
                    throw new \RuntimeException('bukan gambar valid (HTTP '.$response->status().')');
                }
                file_put_contents($target, $body);
                $ok++;
            } catch (\Throwable $e) {
                $fail++;
                $this->newLine();
                $this->warn("Gagal: {$url} ({$e->getMessage()})");
            }
        }
        $bar->finish();
        $this->newLine(2);

        if ($this->option('video')) {
            $local = public_path(config('desanur.hero_video_local'));
            if (! is_file($local) || $this->option('force')) {
                $this->line('Mengunduh video latar Beranda…');
                try {
                    if (! is_dir(dirname($local))) {
                        mkdir(dirname($local), 0755, true);
                    }
                    Http::timeout(300)->sink($local)->get(config('desanur.hero_video'))->throw();
                    $this->info('Video tersimpan di public/'.config('desanur.hero_video_local'));
                } catch (\Throwable $e) {
                    @unlink($local);
                    $this->warn('Video gagal diunduh: '.$e->getMessage());
                }
            }
        }

        $this->info("Selesai: {$ok} diunduh, {$skip} sudah ada, {$fail} gagal. File lokal otomatis dipakai.");

        return $fail > 0 ? self::FAILURE : self::SUCCESS;
    }
}
