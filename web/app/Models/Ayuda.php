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
 * @property Carbon $fecha
 * @property int $anio_cofrade_id
 * @property string $tipo
 * @property string $destinatario
 * @property string|null $entidad
 * @property string|null $importe
 * @property string|null $descripcion
 * @property int|null $movimiento_id
 * @property-read AnioCofrade $anioCofrade
 * @property-read Movimiento|null $movimiento
 */
#[Table('ayudas')]
#[Fillable(['fecha', 'anio_cofrade_id', 'tipo', 'destinatario', 'entidad', 'importe', 'descripcion', 'movimiento_id'])]
class Ayuda extends Model
{
    use LogsActivity;

    public const TIPOS = [
        'economica' => 'Ayuda económica',
        'alimentos' => 'Alimentos',
        'ropa' => 'Ropa y enseres',
        'pago' => 'Pago de recibos',
        'material' => 'Material escolar',
        'donativo' => 'Donativo a entidad',
        'otra' => 'Otra',
    ];

    public const COLORES = [
        'economica' => 'primary',
        'alimentos' => 'success',
        'ropa' => 'info',
        'pago' => 'warning',
        'material' => 'info',
        'donativo' => 'danger',
        'otra' => 'secondary',
    ];

    public const ENTIDADES_SUGERIDAS = ['Cáritas parroquial', 'Banco de Alimentos', 'Manos Unidas', 'Cruz Roja', 'Servicios sociales'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'importe' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('caridad')
            ->logAll()
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function tipoNombre(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }

    /** @return BelongsTo<Movimiento, $this> */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }
}
