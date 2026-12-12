<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string|null $nif
 * @property string|null $telefono
 * @property string|null $email
 */
#[Table('proveedores')]
#[Fillable(['nombre', 'nif', 'telefono', 'email'])]
class Proveedor extends Model
{
    /** @return HasMany<Movimiento, $this> */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }
}
