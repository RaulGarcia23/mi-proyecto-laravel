<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $fecha
 * @property int $anio_cofrade_id
 * @property int $producto_id
 * @property int $cantidad
 * @property string $precio
 * @property string $importe
 * @property string|null $comprador
 * @property int|null $movimiento_id
 * @property-read Producto $producto
 */
#[Table('ventas')]
#[Fillable(['fecha', 'anio_cofrade_id', 'producto_id', 'cantidad', 'precio', 'importe', 'comprador', 'movimiento_id'])]
class Venta extends Model
{
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cantidad' => 'integer',
            'precio' => 'decimal:2',
            'importe' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
