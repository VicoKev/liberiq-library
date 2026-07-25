<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property CarbonImmutable|null $birth_date
 */
#[Fillable(['first_name', 'last_name', 'slug', 'bio', 'birth_date', 'nationality'])]
final class Author extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * @param  Builder<Author>  $query
     * @return Builder<Author>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where('first_name', 'like', "%{$term}%")
            ->orWhere('last_name', 'like', "%{$term}%");
    }

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }
}
