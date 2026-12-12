<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property Carbon|null $fecha_sorteo
 * @property string|null $numeros
 * @property string $precio
 * @property string $donativo
 * @property int|null $movimiento_id
 * @property string|null $observaciones
 * @property-read Movimiento|null $movimiento
 * @property-read Collection<int, Talonario> $talonarios
 */
#[Table('sorteos_loteria')]
#[Fillable(['nombre', 'fecha_sorteo', 'numeros', 'precio', 'donativo', 'movimiento_id', 'observaciones'])]
class SorteoLoteria extends Model
{
    protected function casts(): array
    {
        return [
            'fecha_sorteo' => 'date',
            'precio' => 'decimal:2',
            'donativo' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Movimiento, $this> */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }

    /** @return HasMany<Talonario, $this> */
    public function talonarios(): HasMany
    {
        return $this->hasMany(Talonario::class)->orderBy('numero');
    }
}
