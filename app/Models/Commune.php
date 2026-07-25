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
 * @property-read Departement $departement
 */
#[Fillable(['name', 'departement_id'])]
final class Commune extends Model
{
    use HasFactory, HasUuid;

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    /**
     * @return HasMany<Arrondissement, $this>
     */
    public function arrondissements(): HasMany
    {
        return $this->hasMany(Arrondissement::class);
    }
}
