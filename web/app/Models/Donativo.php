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
 * @property int|null $hermano_id
 * @property string|null $donante
 * @property string $tipo
 * @property string $concepto
 * @property string|null $destino
 * @property string|null $importe
 * @property bool $anonimo
 * @property Carbon|null $agradecido_en
 * @property int|null $movimiento_id
 * @property string|null $observaciones
 * @property-read Hermano|null $hermano
 * @property-read AnioCofrade $anioCofrade
 * @property-read Movimiento|null $movimiento
 */
#[Table('donativos')]
#[Fillable(['fecha', 'anio_cofrade_id', 'hermano_id', 'donante', 'tipo', 'concepto', 'destino', 'importe', 'anonimo', 'agradecido_en', 'movimiento_id', 'observaciones'])]
class Donativo extends Model
{
    use LogsActivity;

    public const TIPOS = ['dinero' => 'Dinero', 'especie' => 'En especie'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'agradecido_en' => 'date',
            'importe' => 'decimal:2',
            'anonimo' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('donativos')
            ->logAll()
            ->logExcept(['created_at', 'updated_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function nombreDonante(): string
    {
        return $this->hermano->nombre_completo ?? (string) $this->donante;
    }

    public function nombrePublico(): string
    {
        return $this->anonimo ? 'Anónimo' : $this->nombreDonante();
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

    /** @return BelongsTo<Movimiento, $this> */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }
}
