<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kelas Favorites - Tabel favorites (SRS 5.1.1): hanya created_at. */
class Favorite extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'destination_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /** Operasi Class Diagram: addFavorite() */
    public static function addFavorite(int $userId, int $destinationId): self
    {
        return static::firstOrCreate(['user_id' => $userId, 'destination_id' => $destinationId]);
    }

    /** Operasi Class Diagram: removeFavorite() */
    public static function removeFavorite(int $userId, int $destinationId): bool
    {
        return (bool) static::where('user_id', $userId)->where('destination_id', $destinationId)->delete();
    }
}
