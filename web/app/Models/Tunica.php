<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $codigo
 * @property string $talla
 * @property string|null $tipo
 * @property string $estado
 * @property string|null $observaciones
 * @property-read PrestamoTunica|null $prestamoActivo
 * @property-read Collection<int, PrestamoTunica> $prestamos
 */
#[Table('tunicas')]
#[Fillable(['codigo', 'talla', 'tipo', 'estado', 'observaciones'])]
class Tunica extends Model
{
    use LogsActivity;

    public const ESTADOS = [
        'buena' => 'Buena',
        'arreglar' => 'Necesita arreglo',
        'baja' => 'De baja',
    ];

    public const COLORES_ESTADO = [
        'buena' => 'success',
        'arreglar' => 'warning',
        'baja' => 'secondary',
    ];

    public const TALLAS_SUGERIDAS = ['4', '6', '8', '10', '12', '14', 'XS', 'S', 'M', 'L', 'XL', 'XXL'];

    public const TIPOS_SUGERIDOS = ['Nazareno', 'Penitente', 'Monaguillo', 'Acólito', 'Mantilla'];

    protected $attributes = [
        'estado' => 'buena',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tunicas')
            ->logAll()
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** @return HasMany<PrestamoTunica, $this> */
    public function prestamos(): HasMany
    {
        return $this->hasMany(PrestamoTunica::class)->orderByDesc('fecha_entrega')->orderByDesc('id');
    }

    /** @return HasOne<PrestamoTunica, $this> */
    public function prestamoActivo(): HasOne
    {
        return $this->hasOne(PrestamoTunica::class)->ofMany(['id' => 'max'], fn ($consulta) => $consulta->whereNull('fecha_devolucion'));
    }
}
