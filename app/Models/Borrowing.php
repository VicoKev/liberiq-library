<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BorrowingStatus;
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
 * @property BorrowingStatus $status
 * @property CarbonImmutable $borrowed_at
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $returned_at
 * @property-read User $user
 * @property-read Copy $copy
 * @property-read Branch $branch
 * @property-read Branch|null $returnedBranch
 * @property-read User $issuedByStaff
 * @property-read User|null $returnedByStaff
 */
#[Fillable(['user_id', 'copy_id', 'branch_id', 'returned_branch_id', 'issued_by', 'returned_by', 'status', 'borrowed_at', 'due_at', 'returned_at', 'is_overdue', 'due_soon_reminder_sent_at', 'extensions_count', 'max_extensions', 'notes'])]
final class Borrowing extends Model
{
    use HasFactory, HasUuid, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getCanExtendAttribute(): bool
    {
        return in_array($this->status, [BorrowingStatus::ACTIVE, BorrowingStatus::EXTENDED], true)
            && $this->extensions_count < $this->max_extensions;
    }

    public function getDaysOverdueAttribute(): int
    {
        if (! $this->is_overdue) {
            return 0;
        }

        $end = $this->returned_at ?? now();

        return (int) $this->due_at->diffInDays($end);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(Copy::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function returnedBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'returned_branch_id');
    }

    public function issuedByStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function returnedByStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /**
     * @param  Builder<Borrowing>  $query
     * @return Builder<Borrowing>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', BorrowingStatus::RETURNED);
    }

    /**
     * @param  Builder<Borrowing>  $query
     * @return Builder<Borrowing>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('is_overdue', true)->whereNull('returned_at');
    }

    /**
     * @param  Builder<Borrowing>  $query
     * @return Builder<Borrowing>
     */
    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'is_overdue' => 'boolean',
            'due_soon_reminder_sent_at' => 'datetime',
            'extensions_count' => 'integer',
            'max_extensions' => 'integer',
            'status' => BorrowingStatus::class,
        ];
    }
}
