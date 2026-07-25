<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Commune $commune
 */
#[Fillable(['name', 'commune_id'])]
final class Arrondissement extends Model
{
    use HasFactory, HasUuid;

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    /**
     * @return HasMany<Quartier, $this>
     */
    public function quartiers(): HasMany
    {
        return $this->hasMany(Quartier::class);
    }
}
