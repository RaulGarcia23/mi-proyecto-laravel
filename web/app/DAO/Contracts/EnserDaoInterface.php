<?php

namespace App\DAO\Contracts;

use App\DTO\FiltroEnseres;
use App\Models\Enser;
use App\Models\PrestamoEnser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends DaoInterface<Enser>
 */
interface EnserDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, Enser> */
    public function paginar(FiltroEnseres $filtro, int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, Enser> */
    public function listar(FiltroEnseres $filtro): Collection;

    public function obtenerConDetalle(int $id): Enser;

    /** @return list<string> */
    public function categorias(): array;

    /** @return list<string> */
    public function ubicaciones(): array;

    public function existeCodigo(string $codigo, ?int $exceptoId = null): bool;

    public function siguienteCodigo(): string;

    /** @return Collection<int, Enser> */
    public function adquiridosEntre(Carbon $desde, Carbon $hasta): Collection;

    /** @return array{total: int, piezas: int, prestados: int, valor: float, restauracion: int} */
    public function contadores(): array;

    /** @param array<string, mixed> $datos */
    public function registrarPrestamo(Enser $enser, array $datos): PrestamoEnser;

    public function cerrarPrestamo(PrestamoEnser $prestamo, Carbon $fecha, ?string $observaciones): PrestamoEnser;

    public function prestamosRetrasados(): int;

    public function prestamo(int $id): PrestamoEnser;

    /** @param array<string, mixed> $datos */
    public function actualizarPrestamo(PrestamoEnser $prestamo, array $datos): PrestamoEnser;

    public function eliminarPrestamo(PrestamoEnser $prestamo): void;

    /** @return Collection<int, Enser> */
    public function visiblesEnWeb(): Collection;
}
