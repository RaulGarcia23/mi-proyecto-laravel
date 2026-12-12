<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\DTO\FiltroHermanos;
use App\Exceptions\ReglaNegocioException;
use App\Models\CategoriaMovimiento;
use App\Models\Hermano;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoteriaService
{
    public function __construct(
        private readonly SorteoLoteriaDaoInterface $sorteos,
        private readonly HermanoDaoInterface $hermanos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TesoreriaService $tesoreria,
        private readonly AnioCofradeService $anios,
    ) {}

    /** @return Collection<int, SorteoLoteria> */
    public function listar(): Collection
    {
        return $this->sorteos->listar();
    }

    public function obtener(int $id): SorteoLoteria
    {
        return $this->sorteos->obtenerConTalonarios($id);
    }

    public function talonario(int $id): Talonario
    {
        return $this->sorteos->talonario($id);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): SorteoLoteria
    {
        return $this->sorteos->crear($datos);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(SorteoLoteria $sorteo, array $datos): SorteoLoteria
    {
        return $this->sorteos->actualizar($sorteo, $datos);
    }

    public function eliminar(SorteoLoteria $sorteo): void
    {
        if ($sorteo->talonarios->contains(fn (Talonario $t) => (float) $t->liquidado > 0)) {
            throw new ReglaNegocioException('No se puede eliminar un sorteo con talonarios ya liquidados.');
        }

        $this->sorteos->eliminar($sorteo);
    }

    public function generarTalonarios(SorteoLoteria $sorteo, int $cantidad, int $participaciones, ?int $desde = null): int
    {
        $primero = $desde ?? $this->sorteos->siguienteTalonario($sorteo);
        $numeros = range($primero, $primero + $cantidad - 1);
        $this->comprobarNumerosLibres($sorteo, $numeros);

        $filas = array_map(fn (int $numero) => ['numero' => $numero, 'participaciones' => $participaciones], $numeros);

        DB::transaction(fn () => $this->sorteos->crearTalonarios($sorteo, $filas));

        return $cantidad;
    }

    public function siguienteTalonario(SorteoLoteria $sorteo): int
    {
        return $this->sorteos->siguienteTalonario($sorteo);
    }

    /** @return Collection<int, Hermano> */
    public function hermanosParaEntregar(): Collection
    {
        return $this->hermanos->listar(new FiltroHermanos);
    }

    public function cambiarTalonario(Talonario $talonario, int $numero, int $participaciones): Talonario
    {
        if ($numero !== $talonario->numero) {
            $this->comprobarNumerosLibres($talonario->sorteo, [$numero], $talonario->id);
        }

        if ($participaciones < $talonario->devueltas) {
            throw new ReglaNegocioException("Ya hay {$talonario->devueltas} participaciones devueltas; no puede tener menos.");
        }

        return $this->sorteos->actualizarTalonario($talonario, ['numero' => $numero, 'participaciones' => $participaciones]);
    }

    public function eliminarTalonario(Talonario $talonario): void
    {
        if ($talonario->entregado() || (float) $talonario->liquidado > 0) {
            throw new ReglaNegocioException("El talonario {$talonario->numero} está entregado; anula antes la entrega.");
        }

        $this->sorteos->eliminarTalonario($talonario);
    }

    public function renumerar(SorteoLoteria $sorteo, int $desde): int
    {
        return DB::transaction(fn () => $this->sorteos->renumerar($sorteo, $desde));
    }

    /** @param list<int> $ids */
    public function eliminarTalonarios(SorteoLoteria $sorteo, array $ids): int
    {
        $talonarios = $sorteo->talonarios->whereIn('id', $ids);
        if ($talonarios->isEmpty()) {
            throw new ReglaNegocioException('Marca al menos un talonario.');
        }

        $this->comprobarSinEntregar($talonarios->all());

        return DB::transaction(fn () => $this->sorteos->eliminarTalonarios($sorteo, array_values($talonarios->modelKeys())));
    }

    public function ajustarCantidad(SorteoLoteria $sorteo, int $total): int
    {
        $talonarios = $sorteo->talonarios->sortBy('numero')->values();
        $actuales = $talonarios->count();

        if ($total > $actuales) {
            $participaciones = $talonarios->last()?->participaciones ?? 25;

            return $this->generarTalonarios($sorteo, $total - $actuales, $participaciones);
        }

        if ($total < $actuales) {
            $sobran = $talonarios->slice($total)->all();
            $this->comprobarSinEntregar($sobran, 'Para dejar '.$total.' hay que quitar los últimos, pero ');

            return -DB::transaction(fn () => $this->sorteos->eliminarTalonarios($sorteo, array_values(array_map(fn (Talonario $t) => $t->id, $sobran))));
        }

        return 0;
    }

    /** @param array<int, Talonario> $talonarios */
    private function comprobarSinEntregar(array $talonarios, string $prefijo = ''): void
    {
        $entregados = array_values(array_filter($talonarios, fn (Talonario $t) => $t->entregado() || (float) $t->liquidado > 0));
        if ($entregados === []) {
            return;
        }

        $numeros = implode(', ', array_map(fn (Talonario $t) => $t->numero, $entregados));
        $mensaje = count($entregados) === 1
            ? "el talonario nº {$numeros} está entregado; anula antes la entrega."
            : "los talonarios nº {$numeros} están entregados; anula antes las entregas.";

        throw new ReglaNegocioException($prefijo === '' ? Str::ucfirst($mensaje) : $prefijo.$mensaje);
    }

    /** @param list<int> $numeros */
    private function comprobarNumerosLibres(SorteoLoteria $sorteo, array $numeros, ?int $exceptoId = null): void
    {
        $repetidos = array_values(array_intersect($numeros, $this->sorteos->numerosTalonarios($sorteo, $exceptoId)));
        if ($repetidos === []) {
            return;
        }

        if (count($repetidos) === 1) {
            throw new ReglaNegocioException("Ya existe el talonario nº {$repetidos[0]} en este sorteo.");
        }

        $lista = implode(', ', array_slice($repetidos, 0, 5)).(count($repetidos) > 5 ? ' y '.(count($repetidos) - 5).' más' : '');

        throw new ReglaNegocioException("Ya existen los talonarios nº {$lista} en este sorteo.");
    }

    /** @param array{hermano_id?: ?int, numero_hermano?: ?int, responsable?: ?string, fecha_entrega?: ?string, observaciones?: ?string} $datos */
    public function entregar(Talonario $talonario, array $datos): Talonario
    {
        $hermanoId = null;
        if (! empty($datos['hermano_id'])) {
            $hermanoId = $this->hermanos->obtenerPorId((int) $datos['hermano_id'])->id;
        } elseif (! empty($datos['numero_hermano'])) {
            $hermano = $this->hermanos->buscarPorNumero((int) $datos['numero_hermano'])
                ?? throw new ReglaNegocioException("No existe ningún hermano con el número {$datos['numero_hermano']}.");
            $hermanoId = $hermano->id;
        }

        $responsable = trim((string) ($datos['responsable'] ?? ''));
        if ($hermanoId === null && $responsable === '') {
            throw new ReglaNegocioException('Elige un hermano de la lista o escribe el nombre de quien se lleva el talonario.');
        }

        return $this->sorteos->actualizarTalonario($talonario, [
            'hermano_id' => $hermanoId,
            'responsable' => $hermanoId === null ? $responsable : null,
            'fecha_entrega' => $datos['fecha_entrega'] ?? Carbon::today()->toDateString(),
            'observaciones' => $datos['observaciones'] ?? $talonario->observaciones,
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @param  array{hermano_id?: ?int, numero_hermano?: ?int, responsable?: ?string, fecha_entrega?: ?string, observaciones?: ?string}  $datos
     */
    public function entregarVarios(SorteoLoteria $sorteo, array $ids, array $datos): int
    {
        $talonarios = $sorteo->talonarios->whereIn('id', $ids);
        if ($talonarios->isEmpty()) {
            throw new ReglaNegocioException('Marca al menos un talonario.');
        }

        $this->comprobarSinEntregar($talonarios->all());

        return DB::transaction(function () use ($talonarios, $datos) {
            $talonarios->each(fn (Talonario $talonario) => $this->entregar($talonario, $datos));

            return $talonarios->count();
        });
    }

    public function liquidar(Talonario $talonario, int $devueltas, float $importe, Carbon $fecha): Talonario
    {
        if (! $talonario->entregado()) {
            throw new ReglaNegocioException('El talonario no está entregado a nadie.');
        }
        if ($devueltas > $talonario->participaciones) {
            throw new ReglaNegocioException("No se pueden devolver más de {$talonario->participaciones} participaciones.");
        }

        return $this->sorteos->actualizarTalonario($talonario, [
            'devueltas' => $devueltas,
            'liquidado' => round($importe, 2),
            'fecha_liquidacion' => $fecha,
        ]);
    }

    public function deshacerLiquidacion(Talonario $talonario): Talonario
    {
        if ($talonario->fecha_liquidacion === null && (float) $talonario->liquidado <= 0) {
            throw new ReglaNegocioException('Este talonario no está liquidado.');
        }
        if ($talonario->sorteo->movimiento_id !== null) {
            throw new ReglaNegocioException('El dinero de este sorteo ya está pasado a tesorería. Borra antes ese ingreso en tesorería.');
        }

        return $this->sorteos->actualizarTalonario($talonario, ['devueltas' => 0, 'liquidado' => 0, 'fecha_liquidacion' => null]);
    }

    public function anularEntrega(Talonario $talonario): Talonario
    {
        if ((float) $talonario->liquidado > 0) {
            throw new ReglaNegocioException('El talonario ya tiene dinero liquidado.');
        }

        return $this->sorteos->actualizarTalonario($talonario, ['hermano_id' => null, 'responsable' => null, 'fecha_entrega' => null, 'devueltas' => 0, 'fecha_liquidacion' => null]);
    }

    /** @return array{talonarios: int, entregados: int, liquidados: int, participaciones: int, vendidas: int, a_liquidar: float, liquidado: float, pendiente: float, beneficio: float} */
    public function resumen(SorteoLoteria $sorteo): array
    {
        $precio = (float) $sorteo->precio;
        $entregados = $sorteo->talonarios->filter(fn (Talonario $t) => $t->entregado());
        $vendidas = $entregados->sum(fn (Talonario $t) => $t->vendidas());
        $aLiquidar = round($entregados->sum(fn (Talonario $t) => $t->aLiquidar($precio)), 2);
        $liquidado = round((float) $sorteo->talonarios->sum(fn (Talonario $t) => (float) $t->liquidado), 2);

        return [
            'talonarios' => $sorteo->talonarios->count(),
            'entregados' => $entregados->count(),
            'liquidados' => $sorteo->talonarios->whereNotNull('fecha_liquidacion')->count(),
            'participaciones' => (int) $sorteo->talonarios->sum('participaciones'),
            'vendidas' => (int) $vendidas,
            'a_liquidar' => $aLiquidar,
            'liquidado' => $liquidado,
            'pendiente' => round($aLiquidar - $liquidado, 2),
            'beneficio' => round($vendidas * (float) $sorteo->donativo, 2),
        ];
    }

    public function registrarIngreso(SorteoLoteria $sorteo, int $cuentaId, ?User $autor): SorteoLoteria
    {
        if ($sorteo->movimiento_id !== null) {
            throw new ReglaNegocioException('El dinero de este sorteo ya está registrado en tesorería.');
        }

        $total = $this->resumen($sorteo)['liquidado'];
        if ($total <= 0) {
            throw new ReglaNegocioException('Todavía no hay dinero liquidado.');
        }

        $categoria = $this->categorias->buscarPorNombre('Lotería');
        $categoria = $categoria instanceof CategoriaMovimiento && $categoria->tipo === 'ingreso' ? $categoria : $this->categorias->deTipo('ingreso')->first();
        if ($categoria === null) {
            throw new ReglaNegocioException('No hay categorías de ingreso en tesorería.');
        }

        return DB::transaction(function () use ($sorteo, $cuentaId, $autor, $total, $categoria) {
            $hoy = Carbon::today();
            $movimiento = $this->tesoreria->crear([
                'tipo' => 'ingreso',
                'fecha' => $hoy->toDateString(),
                'concepto' => $sorteo->nombre,
                'categoria_id' => $categoria->id,
                'cuenta_id' => $cuentaId,
                'anio_cofrade_id' => $this->anios->paraFecha($hoy)->id,
                'importe' => $total,
                'estado' => 'pagado',
                'con_iva' => false,
            ], null, $autor);

            return $this->sorteos->actualizar($sorteo, ['movimiento_id' => $movimiento->id]);
        });
    }

    /** @return Collection<int, Talonario> */
    public function sinLiquidar(): Collection
    {
        return $this->sorteos->talonariosSinLiquidar();
    }
}
