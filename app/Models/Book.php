<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property-read Author $author
 * @property-read Category $category
 * @property-read Publisher|null $publisher
 * @property-read Collection|null $collection
 */
#[Fillable(['author_id', 'category_id', 'publisher_id', 'collection_id', 'collection_number', 'title', 'slug', 'isbn', 'description', 'publication_year', 'language'])]
final class Book extends Model implements HasMedia
{
    use HasFactory, HasUuid, InteractsWithMedia, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->available_copies > 0;
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->getFirstMediaUrl('cover') ?: asset('images/default-cover.svg');
    }

    public function getAverageRatingAttribute(): ?float
    {
        $average = $this->reviews()->avg('rating');

        return $average !== null ? round((float) $average, 1) : null;
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->reviews()->count();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    /**
     * @return HasMany<Copy, $this>
     */
    public function copies(): HasMany
    {
        return $this->hasMany(Copy::class);
    }

    /**
     * @return HasMany<Copy, $this>
     */
    public function availableCopies(): HasMany
    {
        return $this->copies()->available();
    }

    /**
     * @return HasManyThrough<Borrowing, Copy, $this>
     */
    public function borrowings(): HasManyThrough
    {
        return $this->hasManyThrough(Borrowing::class, Copy::class);
    }

    /**
     * @return HasManyThrough<Borrowing, Copy, $this>
     */
    public function activeBorrowings(): HasManyThrough
    {
        return $this->borrowings()->active();
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<WishlistItem, $this>
     */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function pendingReservations(): HasMany
    {
        return $this->reservations()->pending();
    }

    /**
     * @param  Builder<Book>  $query
     * @return Builder<Book>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('available_copies', '>', 0);
    }

    /**
     * @param  Builder<Book>  $query
     * @return Builder<Book>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhereHas('author', fn (Builder $author) => $author
                    ->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%"));
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(200)
            ->height(280)
            ->sharpen(10)
            ->nonQueued();

        $this->addMediaConversion('card')
            ->width(400)
            ->height(560)
            ->nonQueued();
    }

    protected function casts(): array
    {
        return [
            'total_copies' => 'integer',
            'available_copies' => 'integer',
            'publication_year' => 'integer',
            'collection_number' => 'integer',
        ];
    }
}
