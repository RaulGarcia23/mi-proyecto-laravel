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
 * @property int $estacion_id
 * @property int $hermano_id
 * @property int $sitio_cortejo_id
 * @property int|null $trono_id
 * @property int|null $tramo
 * @property int|null $orden
 * @property int $numero
 * @property string $importe
 * @property bool $pagada
 * @property Carbon|null $fecha_pago
 * @property string|null $observaciones
 * @property-read Estacion $estacion
 * @property-read Hermano $hermano
 * @property-read SitioCortejo $sitio
 * @property-read Trono|null $trono
 */
#[Table('papeletas')]
#[Fillable(['estacion_id', 'hermano_id', 'sitio_cortejo_id', 'trono_id', 'tramo', 'orden', 'numero', 'importe', 'pagada', 'fecha_pago', 'observaciones'])]
class Papeleta extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'tramo' => 'integer',
            'orden' => 'integer',
            'importe' => 'decimal:2',
            'pagada' => 'boolean',
            'fecha_pago' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('papeletas')
            ->logOnly(['numero', 'sitio_cortejo_id', 'trono_id', 'tramo', 'orden', 'importe', 'pagada', 'fecha_pago'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /** @return BelongsTo<Estacion, $this> */
    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }

    /** @return BelongsTo<Hermano, $this> */
    public function hermano(): BelongsTo
    {
        return $this->belongsTo(Hermano::class);
    }

    /** @return BelongsTo<SitioCortejo, $this> */
    public function sitio(): BelongsTo
    {
        return $this->belongsTo(SitioCortejo::class, 'sitio_cortejo_id');
    }

    /** @return BelongsTo<Trono, $this> */
    public function trono(): BelongsTo
    {
        return $this->belongsTo(Trono::class);
    }
}
