<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $anio_cofrade_id
 * @property int $hermano_id
 * @property string $numero
 * @property string $importe
 * @property bool $mayor_de_edad
 * @property string $forma_pago
 * @property string $estado
 * @property Carbon|null $fecha_cobro
 * @property Carbon|null $fecha_devolucion
 * @property string|null $motivo_devolucion
 * @property int|null $remesa_id
 * @property string|null $observaciones
 * @property-read Hermano $hermano
 * @property-read AnioCofrade $anioCofrade
 * @property-read Remesa|null $remesa
 */
#[Table('recibos')]
#[Fillable([
    'anio_cofrade_id', 'hermano_id', 'numero', 'importe', 'mayor_de_edad', 'forma_pago', 'estado',
    'fecha_cobro', 'fecha_devolucion', 'motivo_devolucion', 'remesa_id', 'observaciones',
])]
class ReciboCuota extends Model
{
    use LogsActivity;

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'cobrado' => 'Cobrado',
        'devuelto' => 'Devuelto',
        'anulado' => 'Anulado',
    ];

    public const FORMAS_PAGO = [
        'domiciliacion' => 'Domiciliación bancaria',
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'bizum' => 'Bizum',
    ];

    public const MOTIVOS_DEVOLUCION = [
        'AM04' => 'Fondos insuficientes',
        'AC04' => 'Cuenta cancelada',
        'AC01' => 'IBAN incorrecto',
        'MD06' => 'Devuelto a petición del titular',
        'MS02' => 'Rechazado por el titular',
        'MD01' => 'Sin orden de domiciliación',
        'OTRO' => 'Otro motivo',
    ];

    public const COLORES_ESTADO = [
        'pendiente' => 'warning',
        'cobrado' => 'success',
        'devuelto' => 'danger',
        'anulado' => 'secondary',
    ];

    protected function casts(): array
    {
        return [
            'importe' => 'decimal:2',
            'mayor_de_edad' => 'boolean',
            'fecha_cobro' => 'date',
            'fecha_devolucion' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cuotas')
            ->logOnly(['estado', 'forma_pago', 'fecha_cobro', 'fecha_devolucion', 'motivo_devolucion', 'importe'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function cobrable(): bool
    {
        return in_array($this->estado, ['pendiente', 'devuelto'], true);
    }

    public function formaPagoNombre(): string
    {
        return self::FORMAS_PAGO[$this->forma_pago] ?? $this->forma_pago;
    }

    public function motivoDevolucionNombre(): ?string
    {
        return $this->motivo_devolucion === null ? null : (self::MOTIVOS_DEVOLUCION[$this->motivo_devolucion] ?? $this->motivo_devolucion);
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsTo<Remesa, $this> */
    public function remesa(): BelongsTo
    {
        return $this->belongsTo(Remesa::class);
    }
}
