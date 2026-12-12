<?php

namespace App\Http\Controllers;

use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\MemoriaAnualService;
use App\Services\SelectoresService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class MemoriaController extends Controller
{
    public function __construct(private readonly AnioCofradeService $anios) {}

    public function index(Request $request, SelectoresService $selectores): View
    {
        return view('memoria.index', [
            'anios' => $selectores->anios(),
            'anio' => $this->anios->obtener($request->integer('anio_cofrade_id') ?: null),
            'secciones' => $this->disponibles($request),
        ]);
    }

    public function pdf(Request $request, MemoriaAnualService $memoria, ExportadorService $exportador, ActaService $actas): Response
    {
        $disponibles = $this->disponibles($request);
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'secciones' => ['required', 'array', 'min:1'],
            'secciones.*' => [Rule::in(array_keys($disponibles))],
            'presentacion' => ['nullable', 'string', 'max:10000'],
        ], ['secciones.required' => 'Elige al menos un apartado.']);
        $anio = $this->anios->obtener((int) $datos['anio_cofrade_id']);

        return $exportador->pdfEnLinea('pdf.memoria-anual', [
            'anio' => $anio,
            'datos' => $memoria->datos($anio, array_values($datos['secciones'])),
            'presentacion' => $datos['presentacion'] ?? null,
            'firmantes' => $actas->firmantesDeAnio($anio),
        ], "memoria {$anio->nombre}");
    }

    /** @return array<string, string> */
    private function disponibles(Request $request): array
    {
        $secciones = MemoriaAnualService::SECCIONES;
        $usuario = $request->user();
        $permisos = ['caridad' => 'caridad.ver', 'bienhechores' => 'donativos.ver', 'cuentas' => 'tesoreria.ver', 'estacion' => 'papeletas.ver', 'patrimonio' => 'enseres.ver'];
        foreach ($permisos as $seccion => $permiso) {
            if ($usuario === null || ! $usuario->can($permiso)) {
                unset($secciones[$seccion]);
            }
        }

        return $secciones;
    }
}
