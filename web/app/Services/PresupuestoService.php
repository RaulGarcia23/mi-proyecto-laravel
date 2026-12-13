<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\DAO\Contracts\PresupuestoDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CategoriaMovimiento;
use Illuminate\Support\Facades\DB;

class PresupuestoService
{
    public function __construct(
        private readonly PresupuestoDaoInterface $presupuestos,
        private readonly MovimientoDaoInterface $movimientos,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly AnioCofradeDaoInterface $anios,
    ) {}

    /**
     * @return array{
     *     ingresos: list<array{categoria: CategoriaMovimiento, previsto: float, real: float, anterior: ?float, desviacion: float, porcentaje: ?float}>,
     *     gastos: list<array{categoria: CategoriaMovimiento, previsto: float, real: float, anterior: ?float, desviacion: float, porcentaje: ?float}>,
     *     totales: array{ingresos_previstos: float, ingresos_reales: float, ingresos_anterior: float, gastos_previstos: float, gastos_reales: float, gastos_anterior: float, resultado_previsto: float, resultado_real: float},
     *     hay_presupuesto: bool,
     *     anterior: ?AnioCofrade,
     *     superadas: int
     * }
     */
    public function informe(AnioCofrade $anio): array
    {
        $previstos = $this->presupuestos->deAnio($anio->id);
        $reales = $this->movimientos->totalesPorCategoriaDeAnio($anio->id);
        $anterior = $this->anioAnterior($anio);
        $realesAnterior = $anterior === null ? null : $this->movimientos->totalesPorCategoriaDeAnio($anterior->id);
        $filas = ['ingreso' => [], 'gasto' => []];

        foreach ($this->categorias->todos() as $categoria) {
            $previsto = $previstos[$categoria->id] ?? 0.0;
            $real = $reales[$categoria->id] ?? 0.0;
            if (! isset($filas[$categoria->tipo])) {
                continue;
            }
            $filas[$categoria->tipo][] = [
                'categoria' => $categoria,
                'previsto' => $previsto,
                'real' => $real,
                'anterior' => $realesAnterior === null ? null : ($realesAnterior[$categoria->id] ?? 0.0),
                'desviacion' => round($real - $previsto, 2),
                'porcentaje' => $previsto > 0 ? round($real / $previsto * 100, 1) : null,
            ];
        }

        $suma = fn (string $tipo, string $campo) => round(array_sum(array_column($filas[$tipo], $campo)), 2);
        $totales = [
            'ingresos_previstos' => $suma('ingreso', 'previsto'),
            'ingresos_reales' => $suma('ingreso', 'real'),
            'ingresos_anterior' => $suma('ingreso', 'anterior'),
            'gastos_previstos' => $suma('gasto', 'previsto'),
            'gastos_reales' => $suma('gasto', 'real'),
            'gastos_anterior' => $suma('gasto', 'anterior'),
        ];
        $totales['resultado_previsto'] = round($totales['ingresos_previstos'] - $totales['gastos_previstos'], 2);
        $totales['resultado_real'] = round($totales['ingresos_reales'] - $totales['gastos_reales'], 2);

        return [
            'ingresos' => $filas['ingreso'],
            'gastos' => $filas['gasto'],
            'totales' => $totales,
            'hay_presupuesto' => $previstos !== [],
            'anterior' => $anterior,
            'superadas' => count(array_filter($filas['gasto'], fn (array $f) => $f['previsto'] > 0 && $f['real'] > $f['previsto'])),
        ];
    }

    /** @param array<int|string, mixed> $importes */
    public function guardar(AnioCofrade $anio, array $importes): void
    {
        $validas = $this->categorias->todos()->pluck('id')->all();
        $limpios = [];
        foreach ($importes as $categoriaId => $importe) {
            if (in_array((int) $categoriaId, $validas, true)) {
                $limpios[(int) $categoriaId] = max(0, round((float) str_replace(',', '.', (string) $importe), 2));
            }
        }

        DB::transaction(fn () => $this->presupuestos->guardar($anio->id, $limpios));
    }

    public function anioAnterior(AnioCofrade $anio): ?AnioCofrade
    {
        return $this->anios->buscarPorAnioInicio($anio->anio_inicio - 1);
    }

    public function copiarDeAnioAnterior(AnioCofrade $anio, string $origen): int
    {
        $anterior = $this->anioAnterior($anio) ?? throw new ReglaNegocioException('No existe el año cofrade anterior.');
        $importes = $origen === 'real'
            ? $this->movimientos->totalesPorCategoriaDeAnio($anterior->id)
            : $this->presupuestos->deAnio($anterior->id);

        $importes = array_filter($importes, fn (float $i) => $i > 0);
        if ($importes === []) {
            throw new ReglaNegocioException($origen === 'real'
                ? "No hay movimientos en {$anterior->nombre}."
                : "No hay presupuesto en {$anterior->nombre}.");
        }

        DB::transaction(fn () => $this->presupuestos->guardar($anio->id, $importes));

        return count($importes);
    }
}
