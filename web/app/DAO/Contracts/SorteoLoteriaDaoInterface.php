<?php

namespace App\DAO\Contracts;

use App\Models\SorteoLoteria;
use App\Models\Talonario;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<SorteoLoteria>
 */
interface SorteoLoteriaDaoInterface extends DaoInterface
{
    /** @return Collection<int, SorteoLoteria> */
    public function listar(): Collection;

    public function obtenerConTalonarios(int $id): SorteoLoteria;

    public function talonario(int $id): Talonario;

    /** @param array<string, mixed> $datos */
    public function actualizarTalonario(Talonario $talonario, array $datos): Talonario;

    public function siguienteTalonario(SorteoLoteria $sorteo): int;

    /** @return list<int> */
    public function numerosTalonarios(SorteoLoteria $sorteo, ?int $exceptoNumero = null): array;

    /** @return Collection<int, Talonario> */
    public function partes(Talonario $talonario): Collection;

    /** @param array<string, mixed> $datos */
    public function crearTalonario(SorteoLoteria $sorteo, array $datos): Talonario;

    public function eliminarTalonario(Talonario $talonario): void;

    /** @param list<int> $ids */
    public function eliminarTalonarios(SorteoLoteria $sorteo, array $ids): int;

    public function renumerar(SorteoLoteria $sorteo, int $desde): int;

    /** @param list<array<string, mixed>> $filas */
    public function crearTalonarios(SorteoLoteria $sorteo, array $filas): void;

    /** @return Collection<int, Talonario> */
    public function talonariosSinLiquidar(): Collection;

    /** @return Collection<int, Talonario> */
    public function talonariosDeHermano(int $hermanoId): Collection;
}
