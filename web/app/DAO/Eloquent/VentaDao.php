<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\VentaDaoInterface;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends EloquentDao<Venta>
 */
class VentaDao extends EloquentDao implements VentaDaoInterface
{
    protected function modelo(): string
    {
        return Venta::class;
    }

    public function productos(bool $soloActivos = false): Collection
    {
        return Producto::query()
            ->when($soloActivos, fn (Builder $q) => $q->where('activo', true))
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();
    }

    public function producto(int $id): Producto
    {
        return Producto::query()->findOrFail($id);
    }

    public function crearProducto(array $datos): Producto
    {
        return Producto::query()->create($datos);
    }

    public function actualizarProducto(Producto $producto, array $datos): Producto
    {
        $producto->update($datos);

        return $producto;
    }

    public function existeProducto(string $nombre, ?int $exceptoId = null): bool
    {
        return Producto::query()
            ->where('nombre', $nombre)
            ->when($exceptoId !== null, fn (Builder $q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    public function moverStock(Producto $producto, int $cantidad): Producto
    {
        $producto->update(['stock' => $producto->stock + $cantidad]);

        return $producto;
    }

    public function deAnio(int $anioId): Collection
    {
        return $this->consulta()->with('producto')->where('anio_cofrade_id', $anioId)->orderByDesc('fecha')->orderByDesc('id')->get();
    }

    public function sinLiquidar(int $anioId): Collection
    {
        return $this->consulta()->with('producto')->where('anio_cofrade_id', $anioId)->whereNull('movimiento_id')->get();
    }

    public function asignarMovimiento(array $ids, int $movimientoId): void
    {
        $this->consulta()->whereKey($ids)->update(['movimiento_id' => $movimientoId]);
    }
}
