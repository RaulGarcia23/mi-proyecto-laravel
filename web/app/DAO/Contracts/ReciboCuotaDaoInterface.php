<?php

namespace App\DAO\Contracts;

use App\DTO\FiltroRecibos;
use App\Models\ReciboCuota;
use App\Models\Remesa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<ReciboCuota>
 */
interface ReciboCuotaDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, ReciboCuota> */
    public function paginar(FiltroRecibos $filtro, int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, ReciboCuota> */
    public function listar(FiltroRecibos $filtro): Collection;

    /** @return list<int> */
    public function hermanosConRecibo(int $anioCofradeId): array;

    /** @param list<array<string, mixed>> $filas */
    public function insertarVarios(array $filas): void;

    /** @return array<string, array{recibos: int, importe: float}> */
    public function resumenPorEstado(int $anioCofradeId): array;

    /** @return Collection<int, ReciboCuota> */
    public function paraRemesa(int $anioCofradeId, bool $incluirDevueltos): Collection;

    /** @return Collection<int, ReciboCuota> */
    public function pendientesDeCobro(): Collection;

    public function anularPendientesDeHermano(int $hermanoId, string $observacion): int;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, ReciboCuota>
     */
    public function porIds(array $ids): Collection;

    /** @param list<int> $ids */
    public function asignarRemesa(array $ids, ?Remesa $remesa): void;

    /** @return Collection<int, ReciboCuota> */
    public function deRemesa(Remesa $remesa): Collection;

    /** @return Collection<int, ReciboCuota> */
    public function deHermano(int $hermanoId): Collection;

    public function contarDevueltos(): int;
}
