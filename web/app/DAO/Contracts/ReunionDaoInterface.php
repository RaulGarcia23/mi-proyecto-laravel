<?php

namespace App\DAO\Contracts;

use App\Models\Hermano;
use App\Models\Reunion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @extends DaoInterface<Reunion>
 */
interface ReunionDaoInterface extends DaoInterface
{
    /** @return LengthAwarePaginator<int, Reunion> */
    public function paginar(?int $anioCofradeId, int $porPagina): LengthAwarePaginator;

    /** @return Collection<int, Reunion> */
    public function buscarRapido(string $texto, int $limite): Collection;

    /** @return Collection<int, Reunion> */
    public function listarConAsistentes(?int $anioCofradeId): Collection;

    /** @return Collection<int, Hermano> */
    public function asistentes(Reunion $reunion, string $orden = 'alfabetico'): Collection;

    public function registrarAsistente(Reunion $reunion, Hermano $hermano, int $edad, bool $sorteo = false): void;

    public function quitarAsistente(Reunion $reunion, Hermano $hermano): void;

    public function marcarSorteo(Reunion $reunion, Hermano $hermano, bool $sorteo): void;

    public function obtenerConPuntos(int $id): Reunion;

    /** @param list<string> $titulos */
    public function sincronizarPuntos(Reunion $reunion, array $titulos): void;

    /** @param array<int, array{desarrollo: ?string, acuerdo: ?string}> $contenido */
    public function guardarContenidoPuntos(Reunion $reunion, array $contenido): void;

    /** @param list<string> $tipos */
    public function siguienteNumeroActa(int $anioCofradeId, array $tipos): int;

    /**
     * @param  list<string>  $tipos
     * @return Collection<int, Reunion>
     */
    public function actasDeLibro(int $anioCofradeId, array $tipos): Collection;

    /** @return Collection<int, Reunion> */
    public function entre(Carbon $desde, Carbon $hasta): Collection;

    /**
     * @param  list<string>  $tipos
     * @return array<int, int> hermano_id => asistencias
     */
    public function asistenciasPorHermano(int $anioCofradeId, array $tipos): array;

    public function actasSinAprobar(Carbon $anterioresA): int;

    /** @return Collection<int, Reunion> */
    public function asistidasPor(int $hermanoId): Collection;
}
