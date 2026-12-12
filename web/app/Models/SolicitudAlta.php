<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property string $apellido1
 * @property string|null $apellido2
 * @property string|null $dni
 * @property string $sexo
 * @property Carbon $fecha_nacimiento
 * @property string|null $email
 * @property string|null $telefono
 * @property string|null $telefono_fijo
 * @property string $domicilio
 * @property string|null $codigo_postal
 * @property string $localidad
 * @property string $provincia
 * @property string|null $tutor
 * @property string|null $observaciones
 * @property string|null $bautismo_parroquia
 * @property Carbon|null $bautismo_fecha
 * @property string|null $bautismo_libro
 * @property string|null $bautismo_folio
 * @property string|null $bautismo_numero
 * @property string|null $iban
 * @property string|null $titular_nombre
 * @property bool $consentimiento_imagen
 * @property bool $consentimiento_comunicaciones
 * @property string|null $ip
 * @property string $estado
 * @property int|null $hermano_id
 * @property Carbon|null $created_at
 * @property-read Hermano|null $hermano
 */
#[Table('solicitudes_alta')]
#[Fillable([
    'nombre', 'apellido1', 'apellido2', 'dni', 'sexo', 'fecha_nacimiento', 'email', 'telefono', 'telefono_fijo', 'domicilio',
    'codigo_postal', 'localidad', 'provincia', 'tutor', 'observaciones', 'consentimiento_imagen',
    'consentimiento_comunicaciones', 'ip', 'estado', 'hermano_id',
    'bautismo_parroquia', 'bautismo_fecha', 'bautismo_libro', 'bautismo_folio', 'bautismo_numero',
    'iban', 'titular_nombre', 'password',
])]
#[Hidden(['password'])]
class SolicitudAlta extends Model
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'alta' => 'Dado de alta',
        'descartada' => 'Descartada',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'bautismo_fecha' => 'date',
            'password' => 'hashed',
            'consentimiento_imagen' => 'boolean',
            'consentimiento_comunicaciones' => 'boolean',
        ];
    }

    public function nombreCompleto(): string
    {
        return trim("{$this->nombre} {$this->apellido1} {$this->apellido2}");
    }

    public function edad(): int
    {
        return (int) $this->fecha_nacimiento->diffInYears(Carbon::today(), true);
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }
}
