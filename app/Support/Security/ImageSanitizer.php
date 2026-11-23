<?php

namespace App\Support\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan gambar unggahan yang aman (insecure_file_uploads, information_disclosure).
 *
 * 1. Jenis file ditentukan dari ISI file (magic bytes), bukan nama/Content-Type dari browser.
 * 2. Nama file acak (UUID) + ekstensi sesuai jenis asli -> tidak bisa .php, .phtml, .htaccess, atau ../.
 * 3. Gambar digambar ulang (re-encode) dengan GD: kode tersembunyi di dalam gambar (polyglot)
 *    dan metadata EXIF/GPS terbuang. Bila GD tidak tersedia, file asli disimpan apa adanya
 *    (tetap aman karena folder unggahan tidak mengeksekusi PHP, lihat storage/app/public/.htaccess).
 * 4. Gambar raksasa (image bomb) ditolak sebelum diproses.
 */
class ImageSanitizer
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @return string path relatif di disk public, mis. "destinations/uuid.jpg" */
    public static function store(UploadedFile $file, string $directory): string
    {
        $mime = (string) $file->getMimeType(); // finfo: dibaca dari isi file
        $extension = self::TYPES[$mime] ?? null;
        if (! $extension) {
            throw new \InvalidArgumentException(__('Jenis gambar tidak diizinkan.'));
        }

        $info = @getimagesize($file->getRealPath());
        if (! $info || ($info[0] * $info[1]) > (int) config('security.uploads.max_pixels')) {
            throw new \InvalidArgumentException(__('Ukuran gambar tidak valid atau terlalu besar.'));
        }

        $directory = trim(preg_replace('/[^a-z0-9\-\/]/', '', strtolower($directory)), '/');
        $path = $directory.'/'.Str::uuid()->toString().'.'.$extension;

        $bytes = config('security.uploads.reencode_images') ? self::reencode($file->getRealPath(), $mime) : null;
        if ($bytes !== null) {
            Storage::disk('public')->put($path, $bytes);
        } else {
            Storage::disk('public')->putFileAs($directory, $file, basename($path));
        }

        return $path;
    }

    private static function reencode(string $source, string $mime): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $image = @imagecreatefromstring((string) file_get_contents($source));
        if (! $image) {
            return null;
        }

        ob_start();
        $ok = match ($mime) {
            'image/png' => (function () use ($image) {
                imagesavealpha($image, true);

                return imagepng($image, null, 6);
            })(),
            'image/webp' => function_exists('imagewebp') ? imagewebp($image, null, 85) : false,
            default => imagejpeg($image, null, 85),
        };
        $bytes = ob_get_clean();
        imagedestroy($image);

        return $ok && $bytes ? $bytes : null;
    }
}
