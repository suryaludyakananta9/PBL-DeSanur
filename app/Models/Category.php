<?php

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas Categories - lima kategori resmi SRS:
 * Wisata Alam, Kuliner, Aktivitas dan Rekreasi, Wellness dan Relaksasi, Event dan Aktivitas Lokal.
 */
class Category extends Model
{
    public $timestamps = false;

    public const KULINER = 'kuliner';

    public const EVENT = 'event-dan-aktivitas-lokal';

    protected $fillable = ['name', 'slug', 'description'];

    /** Lima kategori resmi SRS: tidak dapat dihapus dan slug-nya tidak dapat diubah. */
    public function isOfficial(): bool
    {
        return in_array($this->getOriginal('slug') ?? $this->slug, config('desanur.validation.official_categories'), true);
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class);
    }

    public function getDetails(): array
    {
        return $this->only(['id', 'name', 'slug', 'description']);
    }

    public function updateDetails(array $data): bool
    {
        return $this->update($data);
    }

    /** Ikon garis tipis untuk tiap kategori (dipakai di UI). */
    /** Nama & deskripsi dalam bahasa tampilan (lihat App\Support\Content). */
    public function getDisplayNameAttribute(): string
    {
        return (string) Content::get('categories', $this->slug, 'name', $this->name);
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return Content::get('categories', $this->slug, 'description', $this->description);
    }

    public function getIconAttribute(): string
    {
        return config('desanur.category_icons.'.$this->slug, 'compass');
    }
}
