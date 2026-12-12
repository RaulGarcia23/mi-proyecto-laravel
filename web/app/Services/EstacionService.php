<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use App\Models\Estacion;
use App\Models\Papeleta;
use App\Models\SitioCortejo;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Facades\DB;

class EstacionService
{
    public function __construct(
        private readonly EstacionDaoInterface $estaciones,
        private readonly SitioCortejoDaoInterface $sitios,
        private readonly HermanoDaoInterface $hermanos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TesoreriaService $tesoreria,
    ) {}

    public function deAnio(AnioCofrade $anio): Estacion
    {
        return $this->estaciones->obtenerOCrear($anio);
    }

    public function existente(AnioCofrade $anio): ?Estacion
    {
        return $this->estaciones->deAnio($anio);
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

        return $this->estaciones->actualizarPapeleta($papeleta, [
            'sitio_cortejo_id' => $sitio->id,
            'trono_id' => $sitio->requiere_paso ? ($datos['trono_id'] ?? null) : null,
            'tramo' => $datos['tramo'] ?? null,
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
