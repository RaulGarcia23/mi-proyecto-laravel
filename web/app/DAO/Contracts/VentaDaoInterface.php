<?php

namespace App\DAO\Contracts;

use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Venta>
 */
interface VentaDaoInterface extends DaoInterface
{
    /** @return Collection<int, Producto> */
    public function productos(bool $soloActivos = false): Collection;

    public function producto(int $id): Producto;

    /** @param array<string, mixed> $datos */
    public function crearProducto(array $datos): Producto;

    /** @param array<string, mixed> $datos */
    public function actualizarProducto(Producto $producto, array $datos): Producto;

    public function existeProducto(string $nombre, ?int $exceptoId = null): bool;

    public function moverStock(Producto $producto, int $cantidad): Producto;

    /** @return Collection<int, Venta> */
    public function deAnio(int $anioId): Collection;

    /** @return Collection<int, Venta> */
    public function sinLiquidar(int $anioId): Collection;

    /** @param list<int> $ids */
    public function asignarMovimiento(array $ids, int $movimientoId): void;
}
