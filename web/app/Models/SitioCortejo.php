<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string $precio
 * @property int|null $plazas
 * @property bool $requiere_paso
 * @property bool $solicitable
 * @property float $orden
 */
#[Table('sitios_cortejo')]
#[Fillable(['nombre', 'precio', 'plazas', 'requiere_paso', 'solicitable', 'orden'])]
class SitioCortejo extends Model
{
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'plazas' => 'integer',
            'requiere_paso' => 'boolean',
            'solicitable' => 'boolean',
            'orden' => 'float',
        ];
    }

    /** @return HasMany<Papeleta, $this> */
    public function papeletas(): HasMany
    {
        return $this->hasMany(Papeleta::class);
    }

    /** @return HasMany<SolicitudPapeleta, $this> */
    public function solicitudes(): HasMany
    {
        return $this->hasMany(SolicitudPapeleta::class);
    }
}
