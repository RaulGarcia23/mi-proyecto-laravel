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
 * @property string|null $motivo
 * @property string $estado
 * @property Carbon|null $created_at
 * @property-read Hermano $hermano
 */
#[Table('solicitudes_baja')]
#[Fillable(['hermano_id', 'motivo', 'estado'])]
class SolicitudBaja extends Model
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'tramitada' => 'Tramitada',
        'descartada' => 'Descartada',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }
}
