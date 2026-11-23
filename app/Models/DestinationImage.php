<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Kelas DestinationImages - Tabel destination_images (SRS 5.1.1). */
class DestinationImage extends Model
{
    public $timestamps = false;

    protected $fillable = ['destination_id', 'image_path', 'alt_text', 'sort_order'];

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /** Operasi Class Diagram: getDetails() */
    public function getDetails(): array
    {
        return $this->only(['id', 'destination_id', 'image_path', 'alt_text', 'sort_order']);
    }

    /** Operasi Class Diagram: updateImage(): ubah teks alternatif / urutan / path gambar. */
    public function updateImage(array $data): bool
    {
        return $this->update(array_intersect_key($data, array_flip(['image_path', 'alt_text', 'sort_order'])));
    }

    /** image_path boleh berupa URL penuh atau path lokal (storage/ public). */
    /**
     * Teks alternatif dalam bahasa tampilan. Teks bawaan "<nama>, Sanur, Bali" mengikuti nama
     * destinasi yang sudah diterjemahkan; teks buatan Admin ditampilkan apa adanya.
     */
    public function getDisplayAltAttribute(): string
    {
        $destination = $this->destination;
        $alt = (string) ($this->alt_text ?: $destination?->name);
        if (! $destination || app()->isLocale('id')) {
            return $alt;
        }
        if ($alt === $destination->name || $alt === $destination->name.', Sanur, Bali') {
            return str_replace($destination->name, $destination->display_name, $alt);
        }

        return $alt;
    }

    public function getUrlAttribute(): string
    {
        $path = $this->image_path;
        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return (string) Media::url($path); // salinan lokal bila sudah diunduh
        }

        return asset(ltrim($path, '/'));
    }
}
