<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $enser_id
 * @property string $prestado_a
 * @property string|null $contacto
 * @property Carbon $fecha_salida
 * @property Carbon|null $fecha_prevista
 * @property Carbon|null $fecha_devolucion
 * @property string|null $observaciones
 * @property-read Enser $enser
 */
#[Table('prestamos_enseres')]
#[Fillable(['enser_id', 'prestado_a', 'contacto', 'fecha_salida', 'fecha_prevista', 'fecha_devolucion', 'observaciones'])]
class PrestamoEnser extends Model
{
    protected function casts(): array
    {
        return [
            'fecha_salida' => 'date',
            'fecha_prevista' => 'date',
            'fecha_devolucion' => 'date',
        ];
    }

    public function retrasado(): bool
    {
        return $this->fecha_devolucion === null && $this->fecha_prevista !== null && $this->fecha_prevista->lt(Carbon::today());
    }

    /** @return BelongsTo<Enser, $this> */
    public function enser(): BelongsTo
    {
        return $this->belongsTo(Enser::class);
    }
}
