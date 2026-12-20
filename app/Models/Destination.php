<?php

namespace App\Models;

use App\Support\Content;
use App\Support\Format;
use App\Support\GoogleFoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas Destinations (SRS 4.6) - Tabel destinations (SRS 5.1.1).
 */
class Destination extends Model
{
    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DRAFT = 'draft';

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'address', 'latitude', 'longitude',
        'price_min', 'price_max', 'opening_hours', 'estimated_visit_minutes', 'status',
        'source_url', 'verified_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'price_min' => 'float',
        'price_max' => 'float',
        'estimated_visit_minutes' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(DestinationImage::class)->orderBy('sort_order');
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'destination_facility')->using(DestinationFacility::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', Review::STATUS_APPROVED)->latest();
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function itineraryItems(): HasMany
    {
        return $this->hasMany(ItineraryItem::class);
    }

    /** Hanya destinasi berstatus published yang tampil ke publik (UC-04). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /** Operasi Class Diagram: getDetails() */
    public function getDetails(): array
    {
        return $this->load(['category', 'images', 'facilities'])->toArray();
    }

    /** Operasi Class Diagram: updateStatus() - status hanya published atau draft (UC-12). */
    public function updateStatus(string $status): bool
    {
        if (! in_array($status, [self::STATUS_PUBLISHED, self::STATUS_DRAFT], true)) {
            return false;
        }

        return $this->update(['status' => $status]);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function hasPrice(): bool
    {
        return $this->price_min !== null;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function getCoverUrlAttribute(): string
    {
        $image = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        if ($image) {
            return $image->url;
        }

        // Belum ada foto sendiri: foto asli dari Google Maps bila kunci API diisi.
        return GoogleFoto::aktif() && $this->slug
            ? GoogleFoto::url($this)
            : asset(config('desanur.fallback_image'));
    }

    /** Label harga yang jujur (KNF-07): tidak ada data harga => "Belum ada data harga". */
    public function getPriceLabelAttribute(): string
    {
        if ($this->price_min === null) {
            return __('Belum ada data harga');
        }
        if ((float) $this->price_min === 0.0 && (float) ($this->price_max ?? 0) === 0.0) {
            return __('Gratis');
        }
        $min = (float) $this->price_min === 0.0 ? __('Gratis') : Format::rupiah($this->price_min);
        if ($this->price_max && $this->price_max > $this->price_min) {
            return $min.' – '.Format::rupiah($this->price_max);
        }

        return $min;
    }

    public function getVisitLabelAttribute(): string
    {
        $m = $this->estimated_visit_minutes;
        if (! $m) {
            return __('Belum ada data');
        }
        if ($m < 60) {
            return __(':count menit', ['count' => $m]);
        }

        return $m % 60
            ? __(':hours jam :minutes mnt', ['hours' => intdiv($m, 60), 'minutes' => $m % 60])
            : __(':hours jam', ['hours' => intdiv($m, 60)]);
    }

    /** Zona lokasi di kawasan Sanur, diturunkan dari latitude (lihat config/desanur.php). */
    public function getZoneAttribute(): ?string
    {
        if ($this->latitude === null) {
            return null;
        }
        foreach (config('desanur.zones') as $key => $zone) {
            if ($this->latitude <= $zone['lat_max'] && $this->latitude > $zone['lat_min']) {
                return $key;
            }
        }

        return null;
    }

    public function getZoneLabelAttribute(): string
    {
        return __(config('desanur.zones.'.$this->zone.'.label', 'Kawasan Sanur'));
    }

    /* ---------- Konten dalam bahasa tampilan (lihat App\Support\Content) ---------- */

    public function getDisplayNameAttribute(): string
    {
        return (string) Content::get('destinations', $this->slug, 'name', $this->name);
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return Content::get('destinations', $this->slug, 'description', $this->description);
    }

    public function getDisplayOpeningHoursAttribute(): ?string
    {
        return Content::hours($this->opening_hours);
    }

    /** Teks alternatif foto sampul. */
    public function getCoverAltAttribute(): string
    {
        $image = $this->relationLoaded('images') ? $this->images->first() : null;

        return $image ? $image->display_alt : $this->display_name;
    }

    public function getRatingAttribute(): ?float
    {
        $avg = $this->relationLoaded('approvedReviews')
            ? $this->approvedReviews->avg('rating')
            : $this->approvedReviews()->avg('rating');

        return $avg ? round((float) $avg, 1) : null;
    }

    public function googleMapsUrl(): string
    {
        if ($this->hasCoordinates()) {
            return 'https://www.google.com/maps/search/?api=1&query='.$this->latitude.','.$this->longitude;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->name.' Sanur Bali');
    }

    /** Data ringkas untuk peta (JSON ke JavaScript). */
    public function toMapArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->display_name,
            'slug' => $this->slug,
            'category' => $this->category?->display_name,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'image' => $this->cover_url,
            'price' => $this->price_label,
            'visit' => $this->estimated_visit_minutes,
            'hours' => $this->display_opening_hours,
            'url' => route('destination.detail', $this->slug),
        ];
    }
}
