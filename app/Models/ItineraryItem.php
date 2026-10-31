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

    public function itinerary(): BelongsTo { return $this->belongsTo(Itinerary::class); }
    public function destination(): BelongsTo { return $this->belongsTo(Destination::class); }
}
