<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Kelas DestinationImages - Tabel destination_images (SRS 5.1.1). */
class DestinationImage extends Model
{
    public $timestamps = false;

    protected $fillable = ['destination_id', 'image_path', 'alt_text', 'sort_order'];

    public function destination(): BelongsTo { return $this->belongsTo(Destination::class); }

    /** image_path boleh berupa URL penuh atau path lokal (storage/ public). */
    public function getUrlAttribute(): string
    {
        $path = $this->image_path;
        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }
}
