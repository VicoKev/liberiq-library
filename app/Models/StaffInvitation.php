<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Carbon\CarbonImmutable;
use Database\Factories\StaffInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $accepted_at
 * @property-read User $invitedBy
 */
#[Fillable(['email', 'role', 'invited_by', 'token', 'expires_at', 'accepted_at'])]
#[Hidden(['token'])]
final class StaffInvitation extends Model
{
    /** @use HasFactory<StaffInvitationFactory> */
    use HasFactory, HasUuid;

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function generateToken(): string
    {
        return Str::random(48);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at->isPast();
    }

    public function getIsAcceptedAttribute(): bool
    {
        return $this->accepted_at !== null;
    }

    public function getIsPendingAttribute(): bool
    {
        return ! $this->is_accepted && ! $this->is_expired;
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function matchesToken(string $token): bool
    {
        return hash_equals($this->token, hash('sha256', $token));
    }

    /**
     * @param  Builder<StaffInvitation>  $query
     * @return Builder<StaffInvitation>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')
            ->where('expires_at', '>', now());
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
