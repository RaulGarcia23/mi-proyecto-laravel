<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\DTO\FiltroMovimientos;
use App\Models\AnioCofrade;
use Illuminate\Support\Carbon;

class EstadisticasTesoreriaService
{
    public function __construct(
        private readonly MovimientoDaoInterface $movimientos,
        private readonly AnioCofradeDaoInterface $anios,
    ) {}

    /** @return array<string, mixed> */
    public function resumen(FiltroMovimientos $filtro, ?AnioCofrade $anio): array
    {
        $totales = $this->movimientos->totales($filtro);
        $categorias = collect($this->movimientos->totalesPorCategoria($filtro));

        return [
            'totales' => $totales,
            'balance' => round($totales['ingresos'] - $totales['gastos'], 2),
            'gastosPorCategoria' => $categorias->where('tipo', 'gasto')->values()->all(),
            'ingresosPorCategoria' => $categorias->where('tipo', 'ingreso')->values()->all(),
            'porMes' => $this->porMes($filtro, $anio),
            'proveedores' => $this->movimientos->totalesPorProveedor($filtro, 10),
            'cuentas' => $this->movimientos->saldosPorCuenta(),
            'evolucion' => $this->evolucionAnual(),
        ];
    }

    /** @return array{etiquetas: list<string>, ingresos: list<float>, gastos: list<float>} */
    public function porMes(FiltroMovimientos $filtro, ?AnioCofrade $anio): array
    {
        $meses = [];
        if ($anio !== null && $filtro->desde === null && $filtro->hasta === null) {
            $inicio = Carbon::create($anio->anio_inicio, (int) config('resucitado.mes_inicio_anio_cofrade', 9), 1);
            for ($i = 0; $i < 12; $i++) {
                $meses[$inicio->copy()->addMonths($i)->format('Y-m')] = ['ingreso' => 0.0, 'gasto' => 0.0];
            }
        }

        foreach ($this->movimientos->importesConFecha($filtro) as $fila) {
            $clave = $fila['fecha']->format('Y-m');
            $meses[$clave] ??= ['ingreso' => 0.0, 'gasto' => 0.0];
            $meses[$clave][$fila['tipo']] = round($meses[$clave][$fila['tipo']] + $fila['importe'], 2);
        }

        ksort($meses);

        return [
            'etiquetas' => array_map(fn (string $m) => ucfirst(Carbon::createFromFormat('!Y-m', $m)->translatedFormat('M Y')), array_keys($meses)),
            'ingresos' => array_values(array_map(fn (array $m) => $m['ingreso'], $meses)),
            'gastos' => array_values(array_map(fn (array $m) => $m['gasto'], $meses)),
        ];
    }

    /** @return array<string, array{ingresos: float, gastos: float}> */
    public function evolucionAnual(): array
    {
        $totales = $this->movimientos->totalesPorAnio();
        $resultado = [];

        foreach ($this->anios->todos()->sortBy('anio_inicio') as $anio) {
            if (isset($totales[$anio->id])) {
                $resultado[$anio->nombre] = $totales[$anio->id];
            }
        }

        return $resultado;
    }
}
