<?php

namespace App\Http\Controllers;

use App\DTO\FiltroHermanos;
use App\DTO\OpcionesListado;
use App\Services\ExportadorService;
use App\Services\ListadoService;
use App\Services\SelectoresService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ListadoController extends Controller
{
    public function __construct(
        private readonly ListadoService $listados,
        private readonly ExportadorService $exportador,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(): View
    {
        return view('listados.index', ['tipos' => ListadoService::TIPOS]);
    }

    public function mostrar(Request $request, string $tipo): View|Response
    {
        abort_unless($this->listados->existe($tipo), 404);

        $filtro = FiltroHermanos::desdeArray($request->query());
        $opciones = OpcionesListado::desdeArray($request->query());
        $listado = $this->listados->generar($tipo, $filtro, $opciones);
        $nombre = $listado->titulo.' '.now()->format('Y-m-d');

        return match ($request->query('formato')) {
            'pdf' => $this->exportador->pdf('pdf.listado', ['listado' => $listado], $nombre, count($listado->cabeceras) > 6 ? 'landscape' : 'portrait'),
            'xlsx' => $this->exportador->xlsx($nombre, $listado->cabeceras, $listado->filas()),
            default => view('listados.mostrar', [
                'tipo' => $tipo,
                'listado' => $listado,
                'filtro' => $this->listados->filtroPara($tipo, $filtro),
                'opciones' => $opciones,
                'columnasSeleccionadas' => $opciones->columnas ?? $this->listados->columnasPorDefecto($tipo),
                'emails' => $this->listados->emails($tipo, $filtro, $opciones),
            ] + $this->selectores->paraHermano()),
        };
    }
}
