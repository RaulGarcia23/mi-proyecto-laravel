<?php

namespace App\Http\Controllers;

use App\Services\AnioCofradeService;
use App\Services\CostaleroService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CostaleroController extends Controller
{
    public function __construct(
        private readonly CostaleroService $costaleros,
        private readonly AnioCofradeService $anios,
    ) {}

    public function index(Request $request, SelectoresService $selectores): View
    {
        $anio = $this->anios->actual();

        return view('costaleros.index', [
            'cuadrante' => $this->costaleros->cuadrante($request->integer('trono_id') ?: null),
            'asistencias' => $this->costaleros->asistencias($anio),
            'anio' => $anio,
            'tronos' => $selectores->tronos(),
            'tronoId' => $request->integer('trono_id') ?: null,
        ]);
    }

    public function pdf(Request $request, ExportadorService $exportador): Response
    {
        $anio = $this->anios->actual();

        return $exportador->pdfEnLinea('pdf.cuadrante', [
            'cuadrante' => $this->costaleros->cuadrante($request->integer('trono_id') ?: null),
            'asistencias' => $this->costaleros->asistencias($anio),
            'anio' => $anio,
        ], 'cuadrante-costaleros');
    }
}
