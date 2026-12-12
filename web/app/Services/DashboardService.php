<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\Models\AnioCofrade;
use Illuminate\Support\Carbon;

class DashboardService
{
    public const RANGOS_EDAD = [
        '0-17' => [0, 17],
        '18-30' => [18, 30],
        '31-45' => [31, 45],
        '46-60' => [46, 60],
        '61-75' => [61, 75],
        '76+' => [76, 200],
    ];

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly AnioCofradeDaoInterface $anios,
        private readonly CuotaService $cuotas,
        private readonly AnioCofradeService $anioCofradeService,
    ) {}

    /** @return array<string, mixed> */
    public function resumen(): array
    {
        $contadores = $this->hermanos->contadores();
        $anioActual = $this->anioCofradeService->actual();
        $importe = $this->cuotas->importeVigente($anioActual);
        $edadMayoria = $importe->edad_mayoria ?? (int) config('resucitado.edad_mayoria', 18);

        $hoy = Carbon::today();
        $edades = array_map(fn (Carbon $f) => (int) $f->diffInYears($hoy, true), $this->hermanos->fechasNacimientoActivos());

        $distribucion = [];
        foreach (self::RANGOS_EDAD as $etiqueta => [$min, $max]) {
            $distribucion[$etiqueta] = count(array_filter($edades, fn (int $e) => $e >= $min && $e <= $max));
        }

        $sinFecha = max(0, $contadores['activos'] - count($edades));
        $mayores = count(array_filter($edades, fn (int $e) => $e >= $edadMayoria)) + $sinFecha;
        $menores = $contadores['activos'] - $mayores;
        $altas = $this->hermanos->altasPorAnio();
        $altasPorAnio = $this->anios->todos()
            ->sortBy('anio_inicio')
            ->mapWithKeys(fn (AnioCofrade $a) => [$a->nombre => $altas[$a->id] ?? 0])
            ->all();

        $censoInicial = null;
        $conAltas = array_keys(array_filter($altasPorAnio));
        if (count($conAltas) > 1) {
            $censoInicial = ['anio' => $conAltas[0], 'hermanos' => $altasPorAnio[$conAltas[0]]];
            $altasPorAnio = array_slice($altasPorAnio, array_search($conAltas[0], array_keys($altasPorAnio), true) + 1, null, true);
        }

        if ($sinFecha > 0) {
            $distribucion['Sin fecha'] = $sinFecha;
        }

        return [
            'contadores' => $contadores,
            'mayores' => $mayores,
            'menores' => $menores,
            'sinFechaNacimiento' => $sinFecha,
            'anioActual' => $anioActual,
            'importe' => $importe,
            'recaudacionPrevista' => $importe ? round($mayores * (float) $importe->importe_mayor + $menores * (float) $importe->importe_menor, 2) : null,
            'distribucionEdades' => $distribucion,
            'altasPorAnio' => $altasPorAnio,
            'censoInicial' => $censoInicial,
            'cumplenMayoria' => $this->cuotas->cumplenMayoria($anioActual)->count(),
        ];
    }
}
