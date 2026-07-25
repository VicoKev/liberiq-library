<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CopyStatus;
use App\Observers\CopyObserver;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property CopyStatus $status
 * @property-read Book $book
 * @property-read Branch $branch
 * @property-read Shelf|null $shelf
 */
#[Fillable(['book_id', 'branch_id', 'shelf_id', 'barcode', 'status', 'condition', 'acquired_at', 'acquisition_cost', 'notes'])]
#[ObservedBy(CopyObserver::class)]
final class Copy extends Model
{
    use HasFactory, HasUuid, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function shelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    /**
     * @return HasOne<Reservation, $this>
     */
    public function activeReservation(): HasOne
    {
        return $this->hasOne(Reservation::class)->ready();
    }

    /**
     * @param  Builder<Copy>  $query
     * @return Builder<Copy>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', CopyStatus::AVAILABLE);
    }

    protected function casts(): array
    {
        return [
            'status' => CopyStatus::class,
            'acquired_at' => 'date',
            'acquisition_cost' => 'decimal:2',
        ];
    }
}
