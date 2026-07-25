<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Traits\HasUuid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property ReservationStatus $status
 * @property CarbonImmutable|null $expires_at
 * @property-read User $user
 * @property-read Book $book
 * @property-read Branch $branch
 * @property-read Copy|null $copy
 */
#[Fillable(['user_id', 'book_id', 'branch_id', 'copy_id', 'status', 'requested_at', 'ready_at', 'expires_at', 'fulfilled_at'])]
final class Reservation extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(Copy::class);
    }

    public function getQueuePositionAttribute(): ?int
    {
        if ($this->status !== ReservationStatus::PENDING) {
            return null;
        }

        return self::query()
            ->pending()
            ->where('book_id', $this->book_id)
            ->where('branch_id', $this->branch_id)
            ->where('requested_at', '<', $this->requested_at)
            ->count() + 1;
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::PENDING);
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function scopeReady(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::READY);
    }

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'ready_at' => 'datetime',
            'expires_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'status' => ReservationStatus::class,
        ];
    }
}
