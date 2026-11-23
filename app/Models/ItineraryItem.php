<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kelas ItineraryItems - Tabel itinerary_items (SRS 5.1.1). */
class ItineraryItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['itinerary_id', 'destination_id', 'sequence', 'planned_duration'];

    protected $casts = ['sequence' => 'integer', 'planned_duration' => 'integer'];

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /** Operasi Class Diagram: addDestination(): tambah destinasi ke itinerary pada urutan tertentu. */
    public static function addDestination(Itinerary $itinerary, int $destinationId, int $sequence, int $plannedDuration): self
    {
        return static::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $destinationId,
            'sequence' => $sequence,
            'planned_duration' => $plannedDuration,
        ]);
    }

    /** Operasi Class Diagram: removeDestination() */
    public function removeDestination(): bool
    {
        return (bool) $this->delete();
    }
}
