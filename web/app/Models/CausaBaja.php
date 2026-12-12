<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 */
#[Table('causas_baja')]
#[Fillable(['nombre'])]
class CausaBaja extends Model
{
    /** @return HasMany<Hermano, $this> */
    public function hermanos(): HasMany
    {
        return $this->hasMany(Hermano::class);
    }
}
