<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string $tipo
 * @property string|null $iban
 * @property string $saldo_inicial
 */
#[Table('cuentas')]
#[Fillable(['nombre', 'tipo', 'iban', 'saldo_inicial'])]
class Cuenta extends Model
{
    public const TIPOS = ['banco' => 'Banco', 'caja' => 'Caja'];

    protected function casts(): array
    {
        return [
            'saldo_inicial' => 'decimal:2',
        ];
    }

    /** @return HasMany<Movimiento, $this> */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }
}
