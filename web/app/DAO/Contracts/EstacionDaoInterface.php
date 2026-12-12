<?php

namespace App\DAO\Contracts;

use App\Models\AnioCofrade;
use App\Models\Estacion;
use App\Models\Papeleta;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends DaoInterface<Estacion>
 */
interface EstacionDaoInterface extends DaoInterface
{
    public function deAnio(AnioCofrade $anio): ?Estacion;

    public function obtenerOCrear(AnioCofrade $anio): Estacion;

    /**
     * @param  array{sitio?: ?int, trono?: ?int, pagada?: ?bool, texto?: ?string}  $filtro
     * @return Collection<int, Papeleta>
     */
    public function papeletas(Estacion $estacion, array $filtro = []): Collection;

    public function papeleta(int $id): Papeleta;

    public function papeletaDeHermano(Estacion $estacion, int $hermanoId): ?Papeleta;

    /** @param array<string, mixed> $datos */
    public function crearPapeleta(array $datos): Papeleta;

    /** @param array<string, mixed> $datos */
    public function actualizarPapeleta(Papeleta $papeleta, array $datos): Papeleta;

    public function eliminarPapeleta(Papeleta $papeleta): void;

    public function siguienteNumero(Estacion $estacion): int;

    public function existeNumero(Estacion $estacion, int $numero, ?int $exceptoId = null): bool;

    public function renumerar(Estacion $estacion, int $desde): int;

    /**
     * @param  list<int>  $sitioIds
     * @return Collection<int, Papeleta>
     */
    public function paraOrganizar(Estacion $estacion, int $tronoId, array $sitioIds, bool $soloSinTramo): Collection;

    /** @param list<array{id: int, tramo: int, orden: int}> $asignaciones */
    public function asignarTramos(array $asignaciones): void;

    public function ocupadas(Estacion $estacion, int $sitioId): int;

    /** @param list<int> $ids */
    public function marcarPagadas(Estacion $estacion, array $ids, string $fecha): int;

    /** @return list<array{sitio: string, papeletas: int, pagadas: int, importe: float, cobrado: float}> */
    public function resumen(Estacion $estacion): array;

    /** @return Collection<int, Papeleta> */
    public function papeletasDeHermano(int $hermanoId): Collection;

    public function sinPagar(Estacion $estacion): int;
}
