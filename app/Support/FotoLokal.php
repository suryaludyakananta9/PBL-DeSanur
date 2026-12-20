<?php

namespace App\Support;

/**
 * Foto asli milik tim DeSanur yang disimpan di repo: public/images/destinasi/<slug>-1.jpg, -2.jpg, ...
 * File di folder ini ikut ter-deploy (tidak hilang seperti unggahan di disk Vercel) dan selalu
 * didahulukan dibanding foto bersumber Wikimedia/Pexels. Urutan mengikuti angka di nama file.
 */
class FotoLokal
{
    public const DIR = 'images/destinasi';

    /** @return list<string> path relatif terhadap public/, mis. "images/destinasi/warung-mak-beng-1.jpg" */
    public static function forSlug(string $slug): array
    {
        $files = [];
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            foreach (glob(public_path(self::DIR.'/'.$slug.'-*.'.$ext)) ?: [] as $file) {
                if (preg_match('/^'.preg_quote($slug, '/').'-(\d+)\.'.$ext.'$/i', basename($file), $m)) {
                    $files[(int) $m[1]] = self::DIR.'/'.basename($file);
                }
            }
        }
        ksort($files);

        return array_values($files);
    }
}
