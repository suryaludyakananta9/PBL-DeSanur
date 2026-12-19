<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kelas Reviews - Tabel reviews (SRS 5.1.1). Status: pending | approved | rejected. */
class Review extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = ['user_id', 'destination_id', 'rating', 'comment', 'status'];

    protected $casts = ['rating' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /** Operasi Class Diagram: createReview() - review baru selalu pending (UC-11). */
    public static function createReview(int $userId, int $destinationId, int $rating, string $comment): self
    {
        // Aturan bisnis UT-12: rating 1–5 dan komentar tidak boleh kosong.
        if ($rating < 1 || $rating > 5) {
            throw new \InvalidArgumentException(__('Rating harus bernilai 1 sampai 5.'));
        }
        if (trim($comment) === '') {
            throw new \InvalidArgumentException(__('Komentar wajib diisi.'));
        }

        return static::create([
            'user_id' => $userId,
            'destination_id' => $destinationId,
            'rating' => $rating,
            'comment' => $comment,
            'status' => self::STATUS_PENDING,
        ]);
    }

    /** Operasi Class Diagram: updateReview() */
    public function updateReview(string $status): bool
    {
        if (! in_array($status, [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
            return false;
        }

        return $this->update(['status' => $status]);
    }
}
