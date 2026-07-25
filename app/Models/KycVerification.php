<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\KycVerificationStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property KycVerificationStatus $status
 * @property-read User $user
 */
#[Fillable(['user_id', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at'])]
final class KycVerification extends Model implements HasMedia
{
    use HasFactory, HasUuid, InteractsWithMedia, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getIsPendingAttribute(): bool
    {
        return $this->status === KycVerificationStatus::PENDING;
    }

    public function getIsApprovedAttribute(): bool
    {
        return $this->status === KycVerificationStatus::APPROVED;
    }

    public function getIsRejectedAttribute(): bool
    {
        return $this->status === KycVerificationStatus::REJECTED;
    }

    public function getIdFrontUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('id_front') ?: null;
    }

    public function getIdBackUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('id_back') ?: null;
    }

    public function getSelfieUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('selfie') ?: null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<KycVerification>  $query
     * @return Builder<KycVerification>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', KycVerificationStatus::PENDING);
    }

    /**
     * @param  Builder<KycVerification>  $query
     * @return Builder<KycVerification>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', KycVerificationStatus::APPROVED);
    }

    /**
     * @param  Builder<KycVerification>  $query
     * @return Builder<KycVerification>
     */
    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', KycVerificationStatus::REJECTED);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('id_front')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('id_back')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('selfie')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'status' => KycVerificationStatus::class,
        ];
    }
}
