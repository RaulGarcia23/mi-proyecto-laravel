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
 * @property int $anio_cofrade_id
 * @property int $cuenta_id
 * @property string $referencia
 * @property string $concepto
 * @property Carbon $fecha_cobro
 * @property string $estado
 * @property int|null $movimiento_id
 * @property Carbon $created_at
 * @property-read AnioCofrade $anioCofrade
 * @property-read Cuenta $cuenta
 * @property-read Movimiento|null $movimiento
 * @property-read Collection<int, ReciboCuota> $recibos
 */
#[Table('remesas')]
#[Fillable(['anio_cofrade_id', 'cuenta_id', 'referencia', 'concepto', 'fecha_cobro', 'estado', 'movimiento_id'])]
class Remesa extends Model
{
    public const ESTADOS = ['generada' => 'Enviada al banco', 'cobrada' => 'Cobrada'];

    protected function casts(): array
    {
        return [
            'fecha_cobro' => 'date',
        ];
    }

    public function cobrada(): bool
    {
        return $this->estado === 'cobrada';
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsTo<Cuenta, $this> */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    /** @return BelongsTo<Movimiento, $this> */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }

    /** @return HasMany<ReciboCuota, $this> */
    public function recibos(): HasMany
    {
        return $this->hasMany(ReciboCuota::class);
    }
}
