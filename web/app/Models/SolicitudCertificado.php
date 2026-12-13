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
 * @property Carbon|null $atendida_en
 * @property Carbon|null $created_at
 * @property-read Hermano $hermano
 */
#[Table('solicitudes_certificado')]
#[Fillable(['hermano_id', 'motivo', 'estado', 'atendida_en'])]
class SolicitudCertificado extends Model
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'preparado' => 'Listo para recoger',
        'descartada' => 'Descartada',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'atendida_en' => 'datetime',
        ];
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }
}
