<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tunica_id
 * @property int $hermano_id
 * @property int $anio_cofrade_id
 * @property Carbon $fecha_entrega
 * @property string $fianza
 * @property Carbon|null $fecha_devolucion
 * @property bool $fianza_devuelta
 * @property string|null $observaciones
 * @property-read Tunica $tunica
 * @property-read Hermano $hermano
 * @property-read AnioCofrade $anioCofrade
 */
#[Table('prestamos_tunica')]
#[Fillable(['tunica_id', 'hermano_id', 'anio_cofrade_id', 'fecha_entrega', 'fianza', 'fecha_devolucion', 'fianza_devuelta', 'observaciones'])]
class PrestamoTunica extends Model
{
    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
            'fecha_devolucion' => 'date',
            'fianza' => 'decimal:2',
            'fianza_devuelta' => 'boolean',
        ];
    }

    /** @return BelongsTo<Tunica, $this> */
    public function tunica(): BelongsTo
    {
        return $this->belongsTo(Tunica::class);
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }
}
