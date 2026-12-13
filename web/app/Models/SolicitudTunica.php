<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $hermano_id
 * @property int $anio_cofrade_id
 * @property string|null $talla
 * @property int|null $altura_cm
 * @property string|null $observaciones
 * @property string $estado
 * @property Carbon|null $created_at
 * @property-read Hermano $hermano
 */
#[Table('solicitudes_tunica')]
#[Fillable(['hermano_id', 'anio_cofrade_id', 'talla', 'altura_cm', 'observaciones', 'estado'])]
class SolicitudTunica extends Model
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'atendida' => 'Atendida',
        'descartada' => 'Descartada',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'altura_cm' => 'integer',
        ];
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }
}
