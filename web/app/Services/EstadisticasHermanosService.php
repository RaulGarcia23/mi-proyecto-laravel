<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\Models\AnioCofrade;
use App\Models\CausaBaja;
use Illuminate\Support\Carbon;

class EstadisticasHermanosService
{
    public const TRAMOS_ANTIGUEDAD = [
        'Menos de 5 años' => [0, 4],
        '5 a 9 años' => [5, 9],
        '10 a 24 años' => [10, 24],
        '25 a 49 años' => [25, 49],
        '50 años o más' => [50, 1000],
    ];

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly AnioCofradeDaoInterface $anios,
        private readonly CausaBajaDaoInterface $causas,
        private readonly AnioCofradeService $anioCofradeService,
    ) {}

    /**
     * @return array{
     *     anios: list<array{nombre: string, anio_inicio: int, inicial: bool, altas: int, altas_hombres: int, altas_mujeres: int, bajas: int, saldo: int, censo: int, variacion: ?float, tasa_bajas: ?float, edad_media_alta: ?float}>,
     *     bajasPorCausa: array<string, int>,
     *     antiguedad: array<string, int>,
     *     actual: int
     * }
     */
    public function resumen(): array
    {
        $anioActual = $this->anioCofradeService->actual()->anio_inicio;
        $inicioPorId = $this->anios->todos()->mapWithKeys(fn (AnioCofrade $a) => [$a->id => $a->anio_inicio])->all();
        $mesInicio = (int) config('resucitado.mes_inicio_anio_cofrade', 9);

        $registros = [];
        foreach ($this->hermanos->datosCenso() as $h) {
            $alta = $h['anio_alta_id'] !== null ? ($inicioPorId[$h['anio_alta_id']] ?? null) : null;
            $alta ??= $h['fecha_alta'] !== null ? $this->anioCofradeService->anioInicioParaFecha($h['fecha_alta']) : null;
            if ($alta === null) {
                continue;
            }

            $fechaReferencia = $h['fecha_alta'] ?? Carbon::create($alta, $mesInicio, 1);
            $registros[] = [
                'alta' => $alta,
                'baja' => $h['baja'] ? ($h['fecha_baja'] !== null ? $this->anioCofradeService->anioInicioParaFecha($h['fecha_baja']) : PHP_INT_MIN) : null,
                'sexo' => $h['sexo'],
                'edad_alta' => $h['fecha_nacimiento'] !== null && $fechaReferencia !== null ? (int) $h['fecha_nacimiento']->diffInYears($fechaReferencia, true) : null,
                'causa' => $h['causa_baja_id'],
            ];
        }

        $primero = $registros === [] ? $anioActual : min(min(array_column($registros, 'alta')), $anioActual);
        $filas = [];
        $censoAnterior = null;

        for ($anio = $primero; $anio <= $anioActual; $anio++) {
            $altas = array_values(array_filter($registros, fn (array $r) => $r['alta'] === $anio));
            $bajas = count(array_filter($registros, fn (array $r) => $r['baja'] === $anio));
            $censo = count(array_filter($registros, fn (array $r) => $r['alta'] <= $anio && ($r['baja'] === null || $r['baja'] > $anio)));
            $edades = array_values(array_filter(array_column($altas, 'edad_alta'), fn ($e) => $e !== null));

            $filas[] = [
                'nombre' => $anio.'/'.substr((string) ($anio + 1), -2),
                'anio_inicio' => $anio,
                'inicial' => $anio === $primero && $primero < $anioActual,
                'altas' => count($altas),
                'altas_hombres' => count(array_filter($altas, fn (array $r) => $r['sexo'] === 'H')),
                'altas_mujeres' => count(array_filter($altas, fn (array $r) => $r['sexo'] === 'M')),
                'bajas' => $bajas,
                'saldo' => count($altas) - $bajas,
                'censo' => $censo,
                'variacion' => $censoAnterior ? round(($censo - $censoAnterior) * 100 / $censoAnterior, 1) : null,
                'tasa_bajas' => $censoAnterior ? round($bajas * 100 / $censoAnterior, 1) : null,
                'edad_media_alta' => $edades === [] ? null : round(array_sum($edades) / count($edades), 1),
            ];
            $censoAnterior = $censo;
        }

        $nombresCausa = $this->causas->todos()->mapWithKeys(fn (CausaBaja $c) => [$c->id => $c->nombre])->all();
        $bajasPorCausa = [];
        foreach ($registros as $r) {
            if ($r['baja'] !== null) {
                $nombre = $r['causa'] !== null ? ($nombresCausa[$r['causa']] ?? 'Otra') : 'Sin indicar';
                $bajasPorCausa[$nombre] = ($bajasPorCausa[$nombre] ?? 0) + 1;
            }
        }
        arsort($bajasPorCausa);

        $antiguedad = array_fill_keys(array_keys(self::TRAMOS_ANTIGUEDAD), 0);
        foreach ($registros as $r) {
            if ($r['baja'] === null) {
                $anos = $anioActual - $r['alta'];
                foreach (self::TRAMOS_ANTIGUEDAD as $tramo => [$min, $max]) {
                    if ($anos >= $min && $anos <= $max) {
                        $antiguedad[$tramo]++;
                    }
                }
            }
        }

        return [
            'anios' => $filas,
            'bajasPorCausa' => $bajasPorCausa,
            'antiguedad' => $antiguedad,
            'actual' => $anioActual,
        ];
    }
}
