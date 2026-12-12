<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $sorteo_loteria_id
 * @property int $numero
 * @property int $participaciones
 * @property int|null $hermano_id
 * @property string|null $responsable
 * @property Carbon|null $fecha_entrega
 * @property int $devueltas
 * @property string $liquidado
 * @property Carbon|null $fecha_liquidacion
 * @property string|null $observaciones
 * @property-read SorteoLoteria $sorteo
 * @property-read Hermano|null $hermano
 */
#[Table('talonarios')]
#[Fillable(['sorteo_loteria_id', 'numero', 'participaciones', 'hermano_id', 'responsable', 'fecha_entrega', 'devueltas', 'liquidado', 'fecha_liquidacion', 'observaciones'])]
class Talonario extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'participaciones' => 'integer',
            'devueltas' => 'integer',
            'liquidado' => 'decimal:2',
            'fecha_entrega' => 'date',
            'fecha_liquidacion' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('loteria')
            ->logOnly(['numero', 'participaciones', 'hermano_id', 'responsable', 'devueltas', 'liquidado', 'fecha_liquidacion'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function nombreResponsable(): ?string
    {
        return $this->hermano->nombre_completo ?? $this->responsable;
    }

    public function clavePersona(): ?string
    {
        if ($this->hermano_id !== null) {
            return 'h'.$this->hermano_id;
        }

        $nombre = trim((string) $this->responsable);

        return $nombre === '' ? null : 'r'.Str::lower(Str::ascii($nombre));
    }

    public function entregado(): bool
    {
        return $this->hermano_id !== null || ($this->responsable !== null && $this->responsable !== '');
    }

    public function vendidas(): int
    {
        return max(0, $this->participaciones - $this->devueltas);
    }

    public function aLiquidar(float $precio): float
    {
        return round($this->vendidas() * $precio, 2);
    }

    public function pendiente(float $precio): float
    {
        return round($this->aLiquidar($precio) - (float) $this->liquidado, 2);
    }

    /** @return BelongsTo<SorteoLoteria, $this> */
    public function sorteo(): BelongsTo
    {
        return $this->belongsTo(SorteoLoteria::class, 'sorteo_loteria_id');
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }
}
