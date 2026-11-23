<?php

namespace App\Models;

use App\Support\Content;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** Kelas Facilities - Tabel facilities (SRS 5.1.1). */
class Facility extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'description'];

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class, 'destination_facility')->using(DestinationFacility::class);
    }

    /** Operasi Class Diagram: getDetails() */
    /** Nama & deskripsi dalam bahasa tampilan; kunci terjemahan = nama asli fasilitas. */
    public function getDisplayNameAttribute(): string
    {
        return (string) Content::get('facilities', Str::slug($this->name), 'name', $this->name);
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return Content::get('facilities', Str::slug($this->name), 'description', $this->description);
    }

    public function getDetails(): array
    {
        return $this->only(['id', 'name', 'description']);
    }

    /** Operasi Class Diagram: updateDetails() */
    public function updateDetails(array $data): bool
    {
        return $this->update($data);
    }
}
