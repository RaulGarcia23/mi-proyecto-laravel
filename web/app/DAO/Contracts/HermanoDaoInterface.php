<?php

namespace App\DAO\Contracts;

use App\DTO\FiltroHermanos;
use App\Models\Hermano;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends DaoInterface<Hermano>
 */
interface HermanoDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, Hermano> */
    public function paginar(FiltroHermanos $filtro, int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, Hermano> */
    public function listar(FiltroHermanos $filtro): Collection;

    /** @return Collection<int, Hermano> */
    public function buscarRapido(string $texto, int $limite): Collection;

    public function buscarPorNumero(int $numero): ?Hermano;

    /** @return Collection<int, Hermano> */
    public function activosPorEmail(string $email): Collection;

    public function obtenerConDetalle(int $id): Hermano;

    public function existeNumero(int $numero, ?int $exceptoId = null): bool;

    public function siguienteNumero(): int;

    public function cambiarEstadoBaja(Hermano $hermano, bool $baja, ?Carbon $fecha, ?int $causaBajaId): Hermano;

    /** @return array{activos: int, bajas: int, costaleros: int, hombres: int, mujeres: int} */
    public function contadores(): array;

    /** @return array<int, int> anio_alta_id => total */
    public function altasPorAnio(): array;

    /** @return array<int, Carbon> */
    public function fechasNacimientoActivos(): array;

    /** @return array<int, string> */
    public function cabezasDeFamilia(): array;

    /** @return list<array{anio_alta_id: ?int, fecha_alta: ?Carbon, fecha_nacimiento: ?Carbon, sexo: ?string, baja: bool, fecha_baja: ?Carbon, causa_baja_id: ?int}> */
    public function datosCenso(): array;

    /** @return Collection<int, Hermano> */
    public function activosNacidosEntre(Carbon $desde, Carbon $hasta): Collection;

    public function anonimizar(Hermano $hermano): void;

    /** @return Collection<int, Hermano> */
    public function bajasAnonimizables(Carbon $bajaAntesDe): Collection;

    /** @return array{sin_consentimiento: int, con_imagen: int, con_comunicaciones: int, anonimizados: int} */
    public function contadoresProteccionDatos(): array;
}
