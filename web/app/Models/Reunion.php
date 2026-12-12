<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $anio_cofrade_id
 * @property Carbon $fecha
 * @property string $titulo
 * @property string|null $lugar
 * @property string|null $observaciones
 * @property string $tipo
 * @property string|null $hora_primera
 * @property string|null $hora_segunda
 * @property string|null $convocatoria_celebrada
 * @property string|null $hora_inicio
 * @property string|null $hora_fin
 * @property string|null $preside
 * @property string|null $secretario
 * @property int|null $numero_acta
 * @property string $estado_acta
 * @property Carbon|null $fecha_aprobacion
 * @property-read AnioCofrade $anioCofrade
 * @property-read Collection<int, ReunionPunto> $puntos
 */
#[Table('reuniones')]
#[Fillable([
    'anio_cofrade_id', 'fecha', 'titulo', 'lugar', 'observaciones', 'tipo', 'hora_primera', 'hora_segunda',
    'convocatoria_celebrada', 'hora_inicio', 'hora_fin', 'preside', 'secretario', 'numero_acta', 'estado_acta', 'fecha_aprobacion',
])]
class Reunion extends Model
{
    use LogsActivity;

    public const TIPOS = [
        'cabildo_ordinario' => 'Cabildo general ordinario',
        'cabildo_extraordinario' => 'Cabildo general extraordinario',
        'junta' => 'Junta de gobierno',
        'ensayo' => 'Ensayo de costaleros',
        'iguala' => 'Igualá de costaleros',
        'otra' => 'Otra reunión',
    ];

    public const LIBROS = [
        'cabildos' => 'Cabildos generales',
        'junta' => 'Juntas de gobierno',
        'otras' => 'Otras reuniones',
    ];

    public const ESTADOS_ACTA = [
        'borrador' => 'Borrador',
        'pendiente' => 'Pendiente de aprobación',
        'aprobada' => 'Aprobada',
    ];

    public const CONVOCATORIAS = [
        'primera' => 'primera',
        'segunda' => 'segunda',
    ];

    public const ORDEN_DEL_DIA = [
        'cabildo_ordinario' => [
            'Preces.',
            'Lectura y aprobación, si procede, del acta de la sesión anterior.',
            'Informe de la Junta de Gobierno.',
            'Estado de cuentas.',
            'Ruegos y preguntas.',
        ],
        'cabildo_extraordinario' => [
            'Preces.',
            'Lectura y aprobación, si procede, del acta de la sesión anterior.',
        ],
        'junta' => [
            'Lectura y aprobación, si procede, del acta de la sesión anterior.',
            'Informe de Presidencia.',
            'Informe de Tesorería.',
            'Ruegos y preguntas.',
        ],
        'otra' => [],
        'ensayo' => [],
        'iguala' => [],
    ];

    protected $attributes = [
        'tipo' => 'cabildo_ordinario',
        'estado_acta' => 'borrador',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_aprobacion' => 'date',
            'numero_acta' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['fecha', 'titulo', 'tipo', 'numero_acta', 'estado_acta', 'fecha_aprobacion'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function hora(string $campo): ?string
    {
        $valor = $this->getAttribute($campo);

        return is_string($valor) && $valor !== '' ? substr($valor, 0, 5) : null;
    }

    public function tipoNombre(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function estadoActaNombre(): string
    {
        return self::ESTADOS_ACTA[$this->estado_acta] ?? $this->estado_acta;
    }

    public function denominacion(): string
    {
        return match ($this->tipo) {
            'cabildo_ordinario' => 'Cabildo General Ordinario',
            'cabildo_extraordinario' => 'Cabildo General Extraordinario',
            'junta' => 'sesión de la Junta de Gobierno',
            default => "reunión «{$this->titulo}»",
        };
    }

    public function esCabildo(): bool
    {
        return str_starts_with($this->tipo, 'cabildo');
    }

    public function actaAprobada(): bool
    {
        return $this->estado_acta === 'aprobada';
    }

    public function libro(): string
    {
        return self::libroDeTipo($this->tipo);
    }

    public static function libroDeTipo(string $tipo): string
    {
        return match ($tipo) {
            'cabildo_ordinario', 'cabildo_extraordinario' => 'cabildos',
            'junta' => 'junta',
            default => 'otras',
        };
    }

    /** @return list<string> */
    public static function tiposDeLibro(string $libro): array
    {
        return array_values(array_filter(array_keys(self::TIPOS), fn (string $tipo) => self::libroDeTipo($tipo) === $libro));
    }

    /** @return HasMany<ReunionPunto, $this> */
    public function puntos(): HasMany
    {
        return $this->hasMany(ReunionPunto::class)->orderBy('orden');
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsToMany<Hermano, $this> */
    public function asistentes(): BelongsToMany
    {
        return $this->belongsToMany(Hermano::class, 'reunion_asistentes')
            ->withPivot(['edad', 'sorteo'])
            ->withTimestamps();
    }
}
