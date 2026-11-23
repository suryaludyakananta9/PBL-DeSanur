<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kelas Itineraries - Tabel itineraries (SRS 5.1.1). */
class Itinerary extends Model
{
    protected $fillable = ['user_id', 'title', 'duration_minutes'];

    protected $casts = ['duration_minutes' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItineraryItem::class)->orderBy('sequence');
    }

    /** Operasi Class Diagram: createItinerary() */
    public static function createItinerary(User $user, string $title, int $durationMinutes): self
    {
        // UT-14: judul kosong ditolak.
        if (trim($title) === '') {
            throw new \InvalidArgumentException(__('Judul itinerary wajib diisi.'));
        }

        return $user->itineraries()->create(['title' => $title, 'duration_minutes' => $durationMinutes]);
    }

    /** Operasi Class Diagram: updateTitle() */
    public function updateTitle(string $title): bool
    {
        if (trim($title) === '') {
            return false;
        }

        return $this->update(['title' => $title]);
    }

    public function getDurationLabelAttribute(): string
    {
        $label = config('desanur.durations.'.$this->duration_key.'.label');

        return $label ? __($label) : __(':count menit', ['count' => $this->duration_minutes]);
    }

    public function getDurationKeyAttribute(): ?string
    {
        foreach (config('desanur.durations') as $key => $d) {
            if ($d['minutes'] === $this->duration_minutes) {
                return $key;
            }
        }

        return null;
    }
}
