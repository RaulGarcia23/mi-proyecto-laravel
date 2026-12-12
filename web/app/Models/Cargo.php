<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property float $orden
 */
#[Table('cargos')]
#[Fillable(['nombre', 'orden'])]
class Cargo extends Model
{
    protected function casts(): array
    {
        return [
            'orden' => 'float',
        ];
    }

    /** @return HasMany<MiembroJunta, $this> */
    public function miembros(): HasMany
    {
        return $this->hasMany(MiembroJunta::class);
    }
}
