<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $estacion_id
 * @property int $hermano_id
 * @property int $sitio_cortejo_id
 * @property int|null $trono_id
 * @property string|null $observaciones
 * @property string $estado
 * @property string|null $motivo
 * @property int|null $papeleta_id
 * @property Carbon|null $created_at
 * @property-read Estacion $estacion
 * @property-read Hermano $hermano
 * @property-read SitioCortejo $sitio
 * @property-read Trono|null $trono
 * @property-read Papeleta|null $papeleta
 */
#[Table('solicitudes_papeleta')]
#[Fillable(['estacion_id', 'hermano_id', 'sitio_cortejo_id', 'trono_id', 'observaciones', 'estado', 'motivo', 'papeleta_id'])]
class SolicitudPapeleta extends Model
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente de revisar',
        'aceptada' => 'Aceptada',
        'rechazada' => 'Rechazada',
    ];

    public const COLORES_ESTADO = [
        'pendiente' => 'warning',
        'aceptada' => 'success',
        'rechazada' => 'danger',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** @return BelongsTo<Estacion, $this> */
    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }

    /** @return BelongsTo<SitioCortejo, $this> */
    public function sitio(): BelongsTo
    {
        return $this->belongsTo(SitioCortejo::class, 'sitio_cortejo_id');
    }

    /** @return BelongsTo<Trono, $this> */
    public function trono(): BelongsTo
    {
        return $this->belongsTo(Trono::class);
    }

    /** @return BelongsTo<Papeleta, $this> */
    public function papeleta(): BelongsTo
    {
        return $this->belongsTo(Papeleta::class);
    }
}
