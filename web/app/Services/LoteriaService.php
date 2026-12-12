<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\CategoriaMovimiento;
use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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

    public function generarTalonarios(SorteoLoteria $sorteo, int $cantidad, int $participaciones): int
    {
        $primero = $this->sorteos->siguienteTalonario($sorteo);
        $filas = [];
        for ($i = 0; $i < $cantidad; $i++) {
            $filas[] = ['numero' => $primero + $i, 'participaciones' => $participaciones];
        }

        DB::transaction(fn () => $this->sorteos->crearTalonarios($sorteo, $filas));

        return $cantidad;
    }

    /** @param array{numero_hermano?: ?int, responsable?: ?string, fecha_entrega?: ?string, observaciones?: ?string} $datos */
    public function entregar(Talonario $talonario, array $datos): Talonario
    {
        $hermanoId = null;
        if (! empty($datos['numero_hermano'])) {
            $hermano = $this->hermanos->buscarPorNumero((int) $datos['numero_hermano'])
                ?? throw new ReglaNegocioException("No existe ningún hermano con el número {$datos['numero_hermano']}.");
            $hermanoId = $hermano->id;
        }

        $responsable = trim((string) ($datos['responsable'] ?? ''));
        if ($hermanoId === null && $responsable === '') {
            throw new ReglaNegocioException('Indica el nº de hermano o el nombre de quien se lleva el talonario.');
        }

        return $this->sorteos->actualizarTalonario($talonario, [
            'hermano_id' => $hermanoId,
            'responsable' => $hermanoId === null ? $responsable : null,
            'fecha_entrega' => $datos['fecha_entrega'] ?? Carbon::today()->toDateString(),
            'observaciones' => $datos['observaciones'] ?? $talonario->observaciones,
        ]);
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
