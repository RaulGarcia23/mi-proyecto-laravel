<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use App\Models\Reunion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReunionService
{
    public function __construct(
        private readonly ReunionDaoInterface $reuniones,
        private readonly HermanoDaoInterface $hermanos,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @return LengthAwarePaginator<int, Reunion> */
    public function paginar(?int $anioCofradeId): LengthAwarePaginator
    {
        return $this->reuniones->paginar($anioCofradeId, (int) config('resucitado.por_pagina', 25));
    }

    /** @return Collection<int, Reunion> */
    public function listar(?int $anioCofradeId): Collection
    {
        return $this->reuniones->listarConAsistentes($anioCofradeId);
    }

    public function obtener(int $id): Reunion
    {
        return $this->reuniones->obtenerPorId($id);
    }

    public function obtenerConPuntos(int $id): Reunion
    {
        return $this->reuniones->obtenerConPuntos($id);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Reunion
    {
        $titulos = self::puntosDesdeTexto($datos['orden_del_dia'] ?? null);
        $datos = $this->conAnio(Arr::except($datos, 'orden_del_dia'));
        $datos['numero_acta'] = $this->reuniones->siguienteNumeroActa(
            (int) $datos['anio_cofrade_id'],
            Reunion::tiposDeLibro(Reunion::libroDeTipo((string) ($datos['tipo'] ?? 'cabildo_ordinario'))),
        );

        return DB::transaction(function () use ($datos, $titulos) {
            $reunion = $this->reuniones->crear($datos);
            $this->reuniones->sincronizarPuntos($reunion, $titulos);

            return $reunion;
        });
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Reunion $reunion, array $datos): Reunion
    {
        $this->comprobarEditable($reunion);
        $titulos = self::puntosDesdeTexto($datos['orden_del_dia'] ?? null);
        $datos = $this->conAnio(Arr::except($datos, 'orden_del_dia'));

        return DB::transaction(function () use ($reunion, $datos, $titulos) {
            $reunion = $this->reuniones->actualizar($reunion, $datos);
            $this->reuniones->sincronizarPuntos($reunion, $titulos);

            return $reunion;
        });
    }

    public function eliminar(Reunion $reunion): void
    {
        $this->comprobarEditable($reunion);
        $this->reuniones->eliminar($reunion);
    }

    public function comprobarEditable(Reunion $reunion): void
    {
        if ($reunion->actaAprobada()) {
            throw new ReglaNegocioException('El acta de esta reunión ya está aprobada. Reábrela si necesitas modificarla.');
        }
    }

    /** @return list<string> */
    public static function puntosDesdeTexto(mixed $texto): array
    {
        if (! is_string($texto)) {
            return [];
        }

        $lineas = preg_split('/\R/u', $texto) ?: [];
        $puntos = [];
        foreach ($lineas as $linea) {
            $linea = trim((string) preg_replace('/^\s*(?:\d+\s*[.)\-:ºª]+|[-*•])\s+/u', '', $linea));
            if ($linea !== '') {
                $puntos[] = mb_substr($linea, 0, 255);
            }
        }

        return $puntos;
    }

    /** @return Collection<int, Hermano> */
    public function asistentes(Reunion $reunion, string $orden = 'alfabetico'): Collection
    {
        return $this->reuniones->asistentes($reunion, $orden);
    }

    public function registrarPorNumero(Reunion $reunion, int $numero): Hermano
    {
        $hermano = $this->hermanos->buscarPorNumero($numero)
            ?? throw new ReglaNegocioException("No existe ningún hermano con el número {$numero}.");

        if ($hermano->baja) {
            throw new ReglaNegocioException("El hermano nº {$numero} está de baja.");
        }

        $this->reuniones->registrarAsistente($reunion, $hermano, $hermano->edadEn($reunion->fecha));

        return $hermano;
    }

    public function quitarAsistente(Reunion $reunion, Hermano $hermano): void
    {
        $this->reuniones->quitarAsistente($reunion, $hermano);
    }

    public function marcarSorteo(Reunion $reunion, Hermano $hermano, bool $sorteo): void
    {
        $this->reuniones->marcarSorteo($reunion, $hermano, $sorteo);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conAnio(array $datos): array
    {
        if (empty($datos['anio_cofrade_id']) && ! empty($datos['fecha'])) {
            $datos['anio_cofrade_id'] = $this->anios->paraFecha(Carbon::parse($datos['fecha']))->id;
        }

        return $datos;
    }
}
