<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $anio_cofrade_id
 * @property int $categoria_id
 * @property string $importe
 * @property-read CategoriaMovimiento $categoria
 */
#[Table('partidas_presupuesto')]
#[Fillable(['anio_cofrade_id', 'categoria_id', 'importe'])]
class PartidaPresupuesto extends Model
{
    protected function casts(): array
    {
        return ['importe' => 'decimal:2'];
    }

    /** @return BelongsTo<CategoriaMovimiento, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaMovimiento::class);
    }
}
