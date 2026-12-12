<?php

namespace App\Http\Controllers;

use App\Services\EstadisticasHermanosService;
use App\Services\ExportadorService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class EstadisticaController extends Controller
{
    public function __construct(private readonly EstadisticasHermanosService $estadisticas) {}

    public function index(): View
    {
        return view('estadisticas.index', $this->estadisticas->resumen());
    }

    public function exportar(ExportadorService $exportador): Response
    {
        $filas = array_map(fn (array $f) => [
            $f['nombre'].($f['inicial'] ? ' (censo inicial)' : ''), $f['altas'], $f['altas_hombres'], $f['altas_mujeres'], $f['bajas'], $f['saldo'], $f['censo'], $f['variacion'], $f['tasa_bajas'], $f['edad_media_alta'],
        ], $this->estadisticas->resumen()['anios']);

        return $exportador->xlsx('estadisticas hermanos '.now()->format('Y-m-d'), [
            'Año cofrade', 'Altas', 'Altas hombres', 'Altas mujeres', 'Bajas', 'Saldo', 'Censo al cierre', 'Variación %', 'Tasa de bajas %', 'Edad media al alta',
        ], $filas);
    }
}
