<?php

namespace App\Http\Controllers;

use App\Services\ExportadorService;
use App\Services\HermanoService;
use App\Services\ProteccionDatosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProteccionDatosController extends Controller
{
    public function __construct(private readonly ProteccionDatosService $proteccion) {}

    public function index(Request $request): View
    {
        $anios = max(1, min(50, $request->integer('anios', ProteccionDatosService::ANIOS_CONSERVACION)));

        return view('proteccion-datos.index', [
            'contadores' => $this->proteccion->contadores(),
            'anonimizables' => $this->proteccion->anonimizables($anios),
            'anios' => $anios,
        ]);
    }

    public function anonimizarBajas(Request $request): RedirectResponse
    {
        $datos = $request->validate(['anios' => ['required', 'integer', 'between:1,50'], 'confirmar' => ['accepted']], ['confirmar.accepted' => 'Marca la casilla para confirmar.']);
        $total = $this->proteccion->anonimizarBajasAntiguas((int) $datos['anios']);

        return redirect()->route('proteccion-datos.index', ['anios' => $datos['anios']])->with('ok', $total === 1 ? '1 hermano anonimizado.' : "{$total} hermanos anonimizados.");
    }

    public function informe(int $id, HermanoService $hermanos, ExportadorService $exportador): Response
    {
        $hermano = $hermanos->obtenerFicha($id);

        return $exportador->pdfEnLinea('pdf.datos-personales', $this->proteccion->informe($hermano), "datos-personales-{$hermano->numero}");
    }

    public function anonimizar(int $id, HermanoService $hermanos): RedirectResponse
    {
        $hermano = $hermanos->obtener($id);
        $this->proteccion->anonimizar($hermano);

        return redirect()->route('hermanos.show', $hermano->id)->with('ok', 'Datos personales eliminados. Se conservan el número, el sexo y las fechas de alta y baja para las estadísticas.');
    }
}
