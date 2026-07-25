<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PenaltyStatus;
use App\Enums\PenaltyType;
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
 * @property PenaltyType $type
 * @property PenaltyStatus $status
 * @property CarbonImmutable|null $paid_at
 * @property-read User $user
 * @property-read Borrowing|null $borrowing
 * @property-read Copy|null $copy
 * @property-read User|null $waivedBy
 */
#[Fillable(['user_id', 'borrowing_id', 'copy_id', 'type', 'amount', 'status', 'waived_by', 'waived_reason', 'waived_at', 'paid_at'])]
final class Penalty extends Model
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

    public function borrowing(): BelongsTo
    {
        return $this->belongsTo(Borrowing::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(Copy::class);
    }

    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /**
     * @param  Builder<Penalty>  $query
     * @return Builder<Penalty>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PenaltyStatus::PENDING);
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'type' => PenaltyType::class,
            'status' => PenaltyStatus::class,
            'waived_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }
}
