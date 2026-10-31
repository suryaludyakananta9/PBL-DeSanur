<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Kelas Facilities - Tabel facilities (SRS 5.1.1). */
class Facility extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'description'];

    public function destinations(): BelongsToMany { return $this->belongsToMany(Destination::class, 'destination_facility')->using(DestinationFacility::class); }

    /** Operasi Class Diagram: getDetails() */
    public function getDetails(): array { return $this->only(['id', 'name', 'description']); }

    /** Operasi Class Diagram: updateDetails() */
    public function updateDetails(array $data): bool { return $this->update($data); }
}
