<?php

namespace App\Http\Controllers;

use App\DTO\FiltroMovimientos;
use App\Services\AnioCofradeService;
use App\Services\EstadisticasTesoreriaService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TesoreriaController extends Controller
{
    public function __construct(
        private readonly EstadisticasTesoreriaService $estadisticas,
        private readonly AnioCofradeService $anios,
    ) {}

    public function index(Request $request, SelectoresService $selectores): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return view('tesoreria.index', [
            'anio' => $anio,
            'anios' => $selectores->anios(),
        ] + $this->estadisticas->resumen(new FiltroMovimientos(anioCofradeId: $anio->id), $anio));
    }

    public function informe(Request $request, ExportadorService $exportador): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return $exportador->pdfEnLinea('pdf.informe-cuentas', [
            'anio' => $anio,
        ] + $this->estadisticas->resumen(new FiltroMovimientos(anioCofradeId: $anio->id), $anio), "informe-cuentas-{$anio->anio_inicio}");
    }
}
