<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\DAO\Contracts\SolicitudPapeletaDaoInterface;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Estacion;
use App\Models\Papeleta;
use App\Models\SitioCortejo;
use App\Models\SolicitudPapeleta;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Facades\DB;

class EstacionService
{
    public const CRITERIOS_CORTEJO = [
        'antiguedad' => 'Antigüedad (nº de hermano)',
        'altura' => 'Altura (los más bajos delante)',
    ];

    public function __construct(
        private readonly EstacionDaoInterface $estaciones,
        private readonly SitioCortejoDaoInterface $sitios,
        private readonly HermanoDaoInterface $hermanos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TesoreriaService $tesoreria,
        private readonly SolicitudPapeletaDaoInterface $solicitudes,
    ) {}

    public function deAnio(AnioCofrade $anio): Estacion
    {
        return $this->estaciones->obtenerOCrear($anio);
    }

    public function existente(AnioCofrade $anio): ?Estacion
    {
        return $this->estaciones->deAnio($anio);
    }

    /** @return Collection<int, Papeleta> */
    public function historialDe(int $hermanoId): Collection
    {
        return $this->estaciones->papeletasDeHermano($hermanoId)
            ->sortByDesc(fn (Papeleta $p) => $p->estacion->anioCofrade->anio_inicio)
            ->values();
    }

    /** @param array<string, mixed> $datos */
    public function guardarDatos(Estacion $estacion, array $datos): Estacion
    {
        return $this->estaciones->actualizar($estacion, $datos);
    }

    /** @return Collection<int, SitioCortejo> */
    public function sitios(): Collection
    {
        return $this->sitios->todos();
    }

    /**
     * @param  array{sitio?: ?int, trono?: ?int, pagada?: ?bool, texto?: ?string}  $filtro
     * @return Collection<int, Papeleta>
     */
    public function papeletas(Estacion $estacion, array $filtro = []): Collection
    {
        return $this->estaciones->papeletas($estacion, $filtro);
    }

    public function papeleta(int $id): Papeleta
    {
        return $this->estaciones->papeleta($id);
    }

    /** @return list<array{sitio: string, papeletas: int, pagadas: int, importe: float, cobrado: float}> */
    public function resumen(Estacion $estacion): array
    {
        return $this->estaciones->resumen($estacion);
    }

    /** @param array{numero: int, sitio_cortejo_id: int, trono_id?: ?int, tramo?: ?int, pagada?: bool, observaciones?: ?string} $datos */
    public function emitir(Estacion $estacion, array $datos): Papeleta
    {
        $hermano = $this->hermanos->buscarPorNumero((int) $datos['numero'])
            ?? throw new ReglaNegocioException("No existe ningún hermano con el número {$datos['numero']}.");

        if ($hermano->baja) {
            throw new ReglaNegocioException("El hermano nº {$hermano->numero} está de baja.");
        }

        if ($this->estaciones->papeletaDeHermano($estacion, $hermano->id) !== null) {
            throw new ReglaNegocioException("{$hermano->nombre_completo} ya tiene papeleta de sitio este año.");
        }

        $sitio = $this->sitios->obtenerPorId((int) $datos['sitio_cortejo_id']);
        $this->comprobarSitio($estacion, $sitio, $datos['trono_id'] ?? null);
        $pagada = (bool) ($datos['pagada'] ?? false);

        return DB::transaction(fn () => $this->estaciones->crearPapeleta([
            'estacion_id' => $estacion->id,
            'hermano_id' => $hermano->id,
            'sitio_cortejo_id' => $sitio->id,
            'trono_id' => $sitio->requiere_paso ? ($datos['trono_id'] ?? null) : null,
            'tramo' => $datos['tramo'] ?? null,
            'numero' => $this->estaciones->siguienteNumero($estacion),
            'importe' => $sitio->precio,
            'pagada' => $pagada,
            'fecha_pago' => $pagada ? Carbon::today() : null,
            'observaciones' => $datos['observaciones'] ?? null,
        ]));
    }

    /** @param array<string, mixed> $datos */
    public function actualizarPapeleta(Papeleta $papeleta, array $datos): Papeleta
    {
        $sitio = $this->sitios->obtenerPorId((int) $datos['sitio_cortejo_id']);
        if ($sitio->id !== $papeleta->sitio_cortejo_id) {
            $this->comprobarSitio($papeleta->estacion, $sitio, $datos['trono_id'] ?? null);
        } elseif ($sitio->requiere_paso && empty($datos['trono_id'])) {
            throw new ReglaNegocioException("El sitio «{$sitio->nombre}» necesita indicar el paso.");
        }

        $pagada = (bool) ($datos['pagada'] ?? false);
        $numero = isset($datos['numero']) ? (int) $datos['numero'] : $papeleta->numero;
        if ($numero !== $papeleta->numero && $this->estaciones->existeNumero($papeleta->estacion, $numero, $papeleta->id)) {
            throw new ReglaNegocioException("Ya hay otra papeleta con el nº {$numero} este año.");
        }

        return $this->estaciones->actualizarPapeleta($papeleta, [
            'numero' => $numero,
            'sitio_cortejo_id' => $sitio->id,
            'trono_id' => $sitio->requiere_paso ? ($datos['trono_id'] ?? null) : null,
            'tramo' => $datos['tramo'] ?? null,
            'orden' => $datos['orden'] ?? null,
            'importe' => $datos['importe'] ?? $papeleta->importe,
            'pagada' => $pagada,
            'fecha_pago' => $pagada ? ($papeleta->fecha_pago ?? Carbon::today()) : null,
            'observaciones' => $datos['observaciones'] ?? null,
        ]);
    }

    public function eliminarPapeleta(Papeleta $papeleta): void
    {
        $this->estaciones->eliminarPapeleta($papeleta);
    }

    public function renumerar(Estacion $estacion, int $desde): int
    {
        return DB::transaction(fn () => $this->estaciones->renumerar($estacion, $desde));
    }

    /**
     * @param  array{trono_id: int, sitios: list<int>, tramos: int, primer_tramo: int, criterio: string, antiguos_cerca: bool, solo_sin_tramo: bool}  $opciones
     * @return array{papeletas: int, tramos: int}
     */
    public function organizarCortejo(Estacion $estacion, array $opciones): array
    {
        $papeletas = $this->estaciones->paraOrganizar($estacion, $opciones['trono_id'], $opciones['sitios'], $opciones['solo_sin_tramo'])->all();
        if ($papeletas === []) {
            throw new ReglaNegocioException('No hay papeletas de esos sitios en ese paso'.($opciones['solo_sin_tramo'] ? ' sin tramo asignado.' : '.'));
        }

        usort($papeletas, $this->comparadorCortejo($opciones['criterio'], $opciones['antiguos_cerca']));

        $total = count($papeletas);
        $tramos = max(1, min($opciones['tramos'], $total));
        $base = intdiv($total, $tramos);
        $sobran = $total % $tramos;

        $asignaciones = [];
        for ($i = 0; $i < $tramos; $i++) {
            $grupo = array_splice($papeletas, 0, $base + ($i < $sobran ? 1 : 0));
            usort($grupo, fn (Papeleta $a, Papeleta $b) => $a->sitio->orden <=> $b->sitio->orden);
            foreach ($grupo as $posicion => $papeleta) {
                $asignaciones[] = ['id' => $papeleta->id, 'tramo' => $opciones['primer_tramo'] + $i, 'orden' => $posicion + 1];
            }
        }

        DB::transaction(fn () => $this->estaciones->asignarTramos($asignaciones));
        activity('papeletas')->performedOn($estacion)->withProperties($opciones + ['papeletas' => $total])->log('Cortejo organizado automáticamente');

        return ['papeletas' => $total, 'tramos' => $tramos];
    }

    /** @return Closure(Papeleta, Papeleta): int */
    private function comparadorCortejo(string $criterio, bool $antiguosCerca): Closure
    {
        $antiguedad = fn (Papeleta $a, Papeleta $b) => $antiguosCerca
            ? $b->hermano->numero <=> $a->hermano->numero
            : $a->hermano->numero <=> $b->hermano->numero;

        if ($criterio === 'altura') {
            return fn (Papeleta $a, Papeleta $b) => [$a->hermano->altura_cm === null, $a->hermano->altura_cm] <=> [$b->hermano->altura_cm === null, $b->hermano->altura_cm]
                ?: $antiguedad($a, $b);
        }

        return $antiguedad;
    }

    /** @return Collection<int, SolicitudPapeleta> */
    public function solicitudesPendientes(Estacion $estacion): Collection
    {
        return $this->solicitudes->pendientes($estacion);
    }

    public function solicitud(int $id): SolicitudPapeleta
    {
        return $this->solicitudes->obtenerConDetalle($id);
    }

    public function aceptarSolicitud(SolicitudPapeleta $solicitud, ?int $tramo): Papeleta
    {
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta solicitud ya estaba revisada.');
        }

        return DB::transaction(function () use ($solicitud, $tramo) {
            $papeleta = $this->emitir($solicitud->estacion, [
                'numero' => $solicitud->hermano->numero,
                'sitio_cortejo_id' => $solicitud->sitio_cortejo_id,
                'trono_id' => $solicitud->trono_id,
                'tramo' => $tramo,
                'pagada' => false,
                'observaciones' => $solicitud->observaciones,
            ]);
            $this->solicitudes->actualizar($solicitud, ['estado' => 'aceptada', 'papeleta_id' => $papeleta->id, 'motivo' => null]);

            return $papeleta;
        });
    }

    /**
     * @param  list<int>  $ids
     * @return array{0: int, 1: list<string>}
     */
    public function aceptarSolicitudes(Estacion $estacion, array $ids): array
    {
        $aceptadas = 0;
        $errores = [];
        foreach ($this->solicitudes->pendientes($estacion)->whereIn('id', $ids)->modelKeys() as $id) {
            $solicitud = $this->solicitud((int) $id);
            try {
                $this->aceptarSolicitud($solicitud, null);
                $aceptadas++;
            } catch (ReglaNegocioException $e) {
                $errores[] = $solicitud->hermano->nombre_completo.': '.$e->getMessage();
            }
        }

        if ($aceptadas === 0 && $errores === []) {
            throw new ReglaNegocioException('Marca al menos una solicitud pendiente.');
        }

        return [$aceptadas, $errores];
    }

    public function rechazarSolicitud(SolicitudPapeleta $solicitud, ?string $motivo): SolicitudPapeleta
    {
        if ($solicitud->estado !== 'pendiente') {
            throw new ReglaNegocioException('Esta solicitud ya estaba revisada.');
        }

        return $this->solicitudes->actualizar($solicitud, ['estado' => 'rechazada', 'motivo' => $motivo]);
    }

    /** @return Collection<int, SolicitudPapeleta> */
    public function solicitudesRechazadas(Estacion $estacion): Collection
    {
        return $this->solicitudes->rechazadas($estacion);
    }

    public function recuperarSolicitud(SolicitudPapeleta $solicitud): SolicitudPapeleta
    {
        if ($solicitud->estado !== 'rechazada') {
            throw new ReglaNegocioException('Solo se pueden recuperar las solicitudes rechazadas.');
        }

        return $this->solicitudes->actualizar($solicitud, ['estado' => 'pendiente', 'motivo' => null]);
    }

    /** @param list<int> $ids */
    public function marcarPagadas(Estacion $estacion, array $ids, Carbon $fecha): int
    {
        return $this->estaciones->marcarPagadas($estacion, $ids, $fecha->toDateString());
    }

    public function anadirCostaleros(Estacion $estacion): int
    {
        $sitio = $this->sitios->todos()->first(fn (SitioCortejo $s) => str_starts_with(mb_strtolower($s->nombre), 'costaler'))
            ?? throw new ReglaNegocioException('No hay ningún sitio «Costalero/a» en el catálogo de sitios del cortejo.');

        $creadas = 0;
        DB::transaction(function () use ($estacion, $sitio, &$creadas) {
            $costaleros = $this->hermanos->listar(new FiltroHermanos(costalero: true, orden: 'numerico'));
            foreach ($costaleros as $hermano) {
                if ($this->estaciones->papeletaDeHermano($estacion, $hermano->id) !== null) {
                    continue;
                }
                $this->estaciones->crearPapeleta([
                    'estacion_id' => $estacion->id,
                    'hermano_id' => $hermano->id,
                    'sitio_cortejo_id' => $sitio->id,
                    'trono_id' => $hermano->trono_id,
                    'numero' => $this->estaciones->siguienteNumero($estacion),
                    'importe' => $sitio->precio,
                    'pagada' => false,
                ]);
                $creadas++;
            }
        });

        return $creadas;
    }

    /** @return ColeccionBase<array-key, ColeccionBase<array-key, Collection<int, Papeleta>>> */
    public function cortejo(Estacion $estacion): ColeccionBase
    {
        return $this->estaciones->papeletas($estacion)
            ->toBase()
            ->groupBy(fn (Papeleta $p) => $p->trono->nombre ?? 'Cortejo general')
            ->map(fn (ColeccionBase $grupo) => $grupo->groupBy(fn (Papeleta $p) => $p->tramo !== null ? 'Tramo '.$p->tramo : 'Sin tramo')->map(fn ($g) => new Collection($g->all())));
    }

    public function registrarIngreso(Estacion $estacion, int $cuentaId, ?User $autor): Estacion
    {
        if ($estacion->movimiento_id !== null) {
            throw new ReglaNegocioException('La recaudación de las papeletas ya está registrada en tesorería.');
        }

        $total = round(array_sum(array_column($this->resumen($estacion), 'cobrado')), 2);
        if ($total <= 0) {
            throw new ReglaNegocioException('No hay papeletas cobradas.');
        }

        $categoria = $this->categorias->buscarPorNombre('Papeletas de sitio');
        $categoria = $categoria instanceof CategoriaMovimiento && $categoria->tipo === 'ingreso' ? $categoria : $this->categorias->deTipo('ingreso')->first();
        if ($categoria === null) {
            throw new ReglaNegocioException('No hay categorías de ingreso en tesorería.');
        }

        return DB::transaction(function () use ($estacion, $cuentaId, $autor, $total, $categoria) {
            $movimiento = $this->tesoreria->crear([
                'tipo' => 'ingreso',
                'fecha' => Carbon::today()->toDateString(),
                'concepto' => 'Papeletas de sitio '.$estacion->anioCofrade->nombre,
                'categoria_id' => $categoria->id,
                'cuenta_id' => $cuentaId,
                'anio_cofrade_id' => $estacion->anio_cofrade_id,
                'importe' => $total,
                'estado' => 'pagado',
                'con_iva' => false,
            ], null, $autor);

            return $this->estaciones->actualizar($estacion, ['movimiento_id' => $movimiento->id]);
        });
    }

    private function comprobarSitio(Estacion $estacion, SitioCortejo $sitio, mixed $tronoId): void
    {
        if ($sitio->requiere_paso && empty($tronoId)) {
            throw new ReglaNegocioException("El sitio «{$sitio->nombre}» necesita indicar el paso.");
        }

        if ($sitio->plazas !== null && $this->estaciones->ocupadas($estacion, $sitio->id) >= $sitio->plazas) {
            throw new ReglaNegocioException("No quedan plazas de «{$sitio->nombre}» ({$sitio->plazas} en total).");
        }
    }
}
