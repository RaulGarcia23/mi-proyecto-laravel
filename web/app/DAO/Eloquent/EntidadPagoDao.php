<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\EntidadPagoDaoInterface;
use App\Models\EntidadPago;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends EloquentCatalogoDao<EntidadPago>
 */
class EntidadPagoDao extends EloquentCatalogoDao implements EntidadPagoDaoInterface
{
    protected function modelo(): string
    {
        return EntidadPago::class;
    }

    protected function relacionesDeUso(): array
    {
        return ['hermanos'];
    }

    protected function ordenPorDefecto(Builder $consulta): void
    {
        $consulta->orderBy('nombre')->orderBy('localidad');
    }

    public function buscarCoincidente(string $nombre, ?string $entidad, ?string $sucursal): ?EntidadPago
    {
        $nombre = trim($nombre);

        if ($entidad !== null && $sucursal !== null) {
            $exacta = $this->consulta()
                ->where('nombre', $nombre)
                ->where('entidad', $entidad)
                ->where('sucursal', $sucursal)
                ->first();
            if ($exacta !== null) {
                return $exacta;
            }
        }

        return $this->consulta()->where('nombre', $nombre)->orderBy('id')->first();
    }
}
