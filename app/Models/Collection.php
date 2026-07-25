<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['publisher_id', 'name', 'slug', 'description'])]
final class Collection extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class)->orderBy('collection_number');
    }
}
