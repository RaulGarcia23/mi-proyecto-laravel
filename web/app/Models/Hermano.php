<?php

namespace App\Models;

use App\Support\Iban;
use Database\Factories\HermanoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $numero
 * @property string $nombre
 * @property string $apellido1
 * @property string|null $apellido2
 * @property string|null $dni
 * @property string $sexo
 * @property Carbon|null $fecha_nacimiento
 * @property string|null $email
 * @property string|null $telefono
 * @property string|null $telefono_fijo
 * @property string $domicilio
 * @property string|null $codigo_postal
 * @property string $localidad
 * @property string $provincia
 * @property string|null $cabeza_familia
 * @property int|null $entidad_pago_id
 * @property string|null $iban
 * @property string|null $bic
 * @property string|null $titular_dni
 * @property string|null $titular_nombre
 * @property Carbon|null $fecha_mandato
 * @property bool $costalero
 * @property int|null $trono_id
 * @property int|null $altura_cm
 * @property int|null $trabajadera
 * @property string|null $puesto_costalero
 * @property Carbon|null $consentimiento_fecha
 * @property bool $consentimiento_imagen
 * @property bool $consentimiento_comunicaciones
 * @property Carbon|null $anonimizado_en
 * @property int $anio_alta_id
 * @property Carbon|null $fecha_alta
 * @property bool $baja
 * @property Carbon|null $fecha_baja
 * @property int|null $causa_baja_id
 * @property string|null $observaciones
 * @property-read int|null $edad
 * @property-read string $nombre_completo
 * @property-read string $nombre_listado
 * @property-read string $direccion_completa
 * @property-read string|null $iban_oculto
 * @property-read string $sexo_nombre
 * @property-read EntidadPago|null $entidadPago
 * @property-read Trono|null $trono
 * @property-read AnioCofrade $anioAlta
 * @property-read CausaBaja|null $causaBaja
 */
#[Table('hermanos')]
#[Fillable([
    'numero', 'nombre', 'apellido1', 'apellido2', 'dni', 'sexo', 'fecha_nacimiento',
    'email', 'telefono', 'telefono_fijo', 'domicilio', 'codigo_postal', 'localidad', 'provincia',
    'cabeza_familia', 'entidad_pago_id', 'iban', 'bic', 'titular_dni', 'titular_nombre', 'fecha_mandato',
    'costalero', 'trono_id', 'altura_cm', 'trabajadera', 'puesto_costalero', 'anio_alta_id', 'fecha_alta', 'observaciones',
    'consentimiento_fecha', 'consentimiento_imagen', 'consentimiento_comunicaciones',
    'bautismo_parroquia', 'bautismo_fecha', 'bautismo_libro', 'bautismo_folio', 'bautismo_numero',
])]
class Hermano extends Model
{
    /** @use HasFactory<HermanoFactory> */
    use HasFactory;

    use LogsActivity;

    public const SEXOS = ['H' => 'Hombre', 'M' => 'Mujer'];

    public const PUESTOS_COSTALERO = [
        'costero' => 'Costero',
        'fijador' => 'Fijador',
        'corriente' => 'Corriente',
        'patero' => 'Patero',
        'contraguia' => 'Contraguía',
        'reserva' => 'Reserva',
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'fecha_nacimiento' => 'date',
            'fecha_alta' => 'date',
            'fecha_baja' => 'date',
            'fecha_mandato' => 'date',
            'bautismo_fecha' => 'date',
            'altura_cm' => 'integer',
            'trabajadera' => 'integer',
            'consentimiento_fecha' => 'date',
            'consentimiento_imagen' => 'boolean',
            'consentimiento_comunicaciones' => 'boolean',
            'anonimizado_en' => 'datetime',
            'costalero' => 'boolean',
            'baja' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('hermanos')
            ->logAll()
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function edadEn(Carbon $fecha): ?int
    {
        return $this->fecha_nacimiento === null ? null : (int) $this->fecha_nacimiento->diffInYears($fecha, true);
    }

    public function esMayorDeEdad(?int $edadMayoria = null, ?Carbon $fecha = null): bool
    {
        $edadMayoria ??= (int) config('resucitado.edad_mayoria', 18);

        return ($this->edadEn($fecha ?? Carbon::today()) ?? PHP_INT_MAX) >= $edadMayoria;
    }

    /** @return Attribute<int|null, never> */
    protected function edad(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->edadEn(Carbon::today()));
    }

    /** @return Attribute<string, never> */
    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->nombre} {$this->apellido1} {$this->apellido2}"));
    }

    /** @return Attribute<string, never> */
    protected function nombreListado(): Attribute
    {
        return Attribute::get(fn (): string => $this->formatearNombreListado());
    }

    private function formatearNombreListado(): string
    {
        return trim("{$this->apellido1} {$this->apellido2}").", {$this->nombre}";
    }

    /** @return Attribute<string, never> */
    protected function direccionCompleta(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->codigo_postal} {$this->localidad}").($this->provincia ? " ({$this->provincia})" : ''));
    }

    /** @return Attribute<string|null, never> */
    protected function ibanOculto(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->iban ? Iban::ocultar($this->iban) : null);
    }

    /** @return Attribute<string, never> */
    protected function sexoNombre(): Attribute
    {
        return Attribute::get(fn (): string => self::SEXOS[$this->sexo] ?? $this->sexo);
    }

    /** @return BelongsTo<EntidadPago, $this> */
    public function entidadPago(): BelongsTo
    {
        return $this->belongsTo(EntidadPago::class);
    }

    /** @return BelongsTo<Trono, $this> */
    public function trono(): BelongsTo
    {
        return $this->belongsTo(Trono::class);
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioAlta(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class, 'anio_alta_id');
    }

    /** @return BelongsTo<CausaBaja, $this> */
    public function causaBaja(): BelongsTo
    {
        return $this->belongsTo(CausaBaja::class);
    }

    /** @return HasMany<MiembroJunta, $this> */
    public function cargosJunta(): HasMany
    {
        return $this->hasMany(MiembroJunta::class);
    }

    /** @return BelongsToMany<Reunion, $this> */
    public function reuniones(): BelongsToMany
    {
        return $this->belongsToMany(Reunion::class, 'reunion_asistentes')
            ->withPivot(['edad', 'sorteo'])
            ->withTimestamps();
    }
}
