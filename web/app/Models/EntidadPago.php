<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string|null $localidad
 * @property string|null $entidad
 * @property string|null $sucursal
 * @property-read string $descripcion
 */
#[Table('entidades_pago')]
#[Fillable(['nombre', 'localidad', 'entidad', 'sucursal'])]
class EntidadPago extends Model
{
    /** @return Attribute<string, never> */
    protected function descripcion(): Attribute
    {
        return Attribute::get(fn (): string => $this->localidad ? "{$this->nombre} ({$this->localidad})" : $this->nombre);
    }

    /** @return HasMany<Hermano, $this> */
    public function hermanos(): HasMany
    {
        return $this->hasMany(Hermano::class);
    }
}
