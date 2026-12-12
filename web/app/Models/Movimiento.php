<?php

namespace App\Models;

use Database\Factories\MovimientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $tipo
 * @property Carbon $fecha
 * @property string $concepto
 * @property int $categoria_id
 * @property int $cuenta_id
 * @property int $anio_cofrade_id
 * @property int|null $proveedor_id
 * @property bool $con_iva
 * @property string|null $base_imponible
 * @property string|null $iva_porcentaje
 * @property string|null $iva_importe
 * @property string $importe
 * @property string $estado
 * @property string|null $numero_factura
 * @property string|null $factura_ruta
 * @property string|null $factura_nombre
 * @property string|null $observaciones
 * @property int|null $creado_por
 * @property-read CategoriaMovimiento $categoria
 * @property-read Cuenta $cuenta
 * @property-read AnioCofrade $anioCofrade
 * @property-read Proveedor|null $proveedor
 * @property-read User|null $autor
 */
#[Table('movimientos')]
#[Fillable([
    'tipo', 'fecha', 'concepto', 'categoria_id', 'cuenta_id', 'anio_cofrade_id', 'proveedor_id',
    'con_iva', 'base_imponible', 'iva_porcentaje', 'iva_importe', 'importe', 'estado',
    'numero_factura', 'factura_ruta', 'factura_nombre', 'observaciones', 'creado_por',
])]
class Movimiento extends Model
{
    /** @use HasFactory<MovimientoFactory> */
    use HasFactory;

    use LogsActivity;

    public const TIPOS = ['ingreso' => 'Ingreso', 'gasto' => 'Gasto'];

    public const ESTADOS = ['pagado' => 'Pagado / cobrado', 'pendiente' => 'Pendiente'];

    public const TIPOS_IVA = [21, 10, 4, 0];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'con_iva' => 'boolean',
            'base_imponible' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
            'iva_importe' => 'decimal:2',
            'importe' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tesoreria')
            ->logAll()
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function esGasto(): bool
    {
        return $this->tipo === 'gasto';
    }

    public function importeConSigno(): float
    {
        return $this->esGasto() ? -(float) $this->importe : (float) $this->importe;
    }

    /** @return BelongsTo<CategoriaMovimiento, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaMovimiento::class, 'categoria_id');
    }

    /** @return BelongsTo<Cuenta, $this> */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsTo<Proveedor, $this> */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
