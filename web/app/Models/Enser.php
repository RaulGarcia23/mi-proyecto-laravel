<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property string|null $categoria
 * @property string|null $descripcion
 * @property string|null $ubicacion
 * @property string $estado
 * @property int $cantidad
 * @property Carbon|null $fecha_adquisicion
 * @property string|null $valor
 * @property string|null $procedencia
 * @property string|null $foto
 * @property bool $visible_web
 * @property string|null $observaciones
 * @property-read PrestamoEnser|null $prestamoActivo
 * @property-read Collection<int, PrestamoEnser> $prestamos
 */
#[Table('enseres')]
#[Fillable([
    'codigo', 'nombre', 'categoria', 'descripcion', 'ubicacion', 'estado', 'cantidad',
    'fecha_adquisicion', 'valor', 'procedencia', 'foto', 'visible_web', 'observaciones',
])]
class Enser extends Model
{
    use LogsActivity;

    public const ESTADOS = [
        'bueno' => 'Buen estado',
        'regular' => 'Regular',
        'malo' => 'Mal estado',
        'restauracion' => 'En restauración',
        'baja' => 'De baja',
    ];

    public const COLORES_ESTADO = [
        'bueno' => 'success',
        'regular' => 'warning',
        'malo' => 'danger',
        'restauracion' => 'info',
        'baja' => 'secondary',
    ];

    public const CATEGORIAS_SUGERIDAS = [
        'Pasos y andas', 'Imaginería', 'Orfebrería', 'Bordados', 'Insignias', 'Túnicas', 'Cera y candelería', 'Ajuar de culto', 'Mobiliario', 'Otros',
    ];

    protected $attributes = [
        'estado' => 'bueno',
        'cantidad' => 1,
        'visible_web' => false,
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha_adquisicion' => 'date',
            'valor' => 'decimal:2',
            'visible_web' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('enseres')
            ->logAll()
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** @return HasMany<PrestamoEnser, $this> */
    public function prestamos(): HasMany
    {
        return $this->hasMany(PrestamoEnser::class)->orderByDesc('fecha_salida')->orderByDesc('id');
    }

    /** @return HasOne<PrestamoEnser, $this> */
    public function prestamoActivo(): HasOne
    {
        return $this->hasOne(PrestamoEnser::class)->ofMany(['id' => 'max'], fn ($consulta) => $consulta->whereNull('fecha_devolucion'));
    }
}
