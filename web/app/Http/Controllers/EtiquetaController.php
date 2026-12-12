<?php

namespace App\Http\Controllers;

use App\DTO\FiltroHermanos;
use App\Services\EtiquetaService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EtiquetaController extends Controller
{
    public function index(SelectoresService $selectores): View
    {
        return view('etiquetas.index', [
            'modos' => EtiquetaService::MODOS,
            'config' => config('resucitado.etiquetas'),
        ] + $selectores->paraHermano());
    }

    public function pdf(Request $request, EtiquetaService $etiquetas, ExportadorService $exportador): Response
    {
        $datos = $request->validate([
            'modo' => ['required', 'in:'.implode(',', array_keys(EtiquetaService::MODOS))],
            'columnas' => ['nullable', 'integer', 'between:1,4'],
            'filas' => ['nullable', 'integer', 'between:1,12'],
            'saltar' => ['nullable', 'integer', 'between:0,47'],
            'con_numero' => ['nullable', 'boolean'],
        ]);

        $config = config('resucitado.etiquetas');
        $columnas = (int) ($datos['columnas'] ?? $config['columnas']);
        $filas = (int) ($datos['filas'] ?? $config['filas']);

        $lista = $etiquetas->generar(FiltroHermanos::desdeArray($request->query()), $datos['modo'], (bool) ($datos['con_numero'] ?? false));

        return $exportador->pdfEnLinea('pdf.etiquetas', [
            'paginas' => $etiquetas->paginar($lista, $columnas, $filas, (int) ($datos['saltar'] ?? 0)),
            'columnas' => $columnas,
            'filas' => $filas,
            'config' => $config,
        ], 'etiquetas');
    }
}
