<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Kelas DestinationFacility (SRS 4.6) — pivot many-to-many Destinations ↔ Facilities.
 * Tabel destination_facility: destination_id, facility_id.
 */
class DestinationFacility extends Pivot
{
    protected $table = 'destination_facility';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = ['destination_id', 'facility_id'];

    /** Operasi Class Diagram: linkFacility() */
    public static function linkFacility(int $destinationId, int $facilityId): void
    {
        static::query()->insertOrIgnore(['destination_id' => $destinationId, 'facility_id' => $facilityId]);
    }

    /** Operasi Class Diagram: unlinkFacility() */
    public static function unlinkFacility(int $destinationId, int $facilityId): void
    {
        static::query()->where('destination_id', $destinationId)->where('facility_id', $facilityId)->delete();
    }

    /** Samakan fasilitas destinasi dengan daftar baru memakai linkFacility()/unlinkFacility(). */
    public static function syncFor(Destination $destination, array $facilityIds): void
    {
        $current = static::query()->where('destination_id', $destination->id)->pluck('facility_id')->map(fn ($id) => (int) $id)->all();
        $wanted = array_map('intval', $facilityIds);
        foreach (array_diff($current, $wanted) as $id) {
            static::unlinkFacility($destination->id, $id);
        }
        foreach (array_diff($wanted, $current) as $id) {
            static::linkFacility($destination->id, $id);
        }
    }
}
