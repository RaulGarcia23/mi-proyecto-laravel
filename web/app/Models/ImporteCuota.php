<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $anio_cofrade_id
 * @property string $importe_mayor
 * @property string $importe_menor
 * @property int $edad_mayoria
 */
#[Table('importes_cuota')]
#[Fillable(['anio_cofrade_id', 'importe_mayor', 'importe_menor', 'edad_mayoria'])]
class ImporteCuota extends Model
{
    protected function casts(): array
    {
        return [
            'importe_mayor' => 'decimal:2',
            'importe_menor' => 'decimal:2',
            'edad_mayoria' => 'integer',
        ];
    }

    /** @return BelongsTo<AnioCofrade, $this> */
    public function anioCofrade(): BelongsTo
    {
        return $this->belongsTo(AnioCofrade::class);
    }
}
