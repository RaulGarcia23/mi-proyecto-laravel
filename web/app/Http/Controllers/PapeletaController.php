<?php

namespace App\Http\Controllers;

use App\Models\Papeleta;
use App\Services\AnioCofradeService;
use App\Services\EstacionService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PapeletaController extends Controller
{
    public function __construct(
        private readonly EstacionService $estaciones,
        private readonly AnioCofradeService $anios,
        private readonly SelectoresService $selectores,
        private readonly ExportadorService $exportador,
    ) {}

    public function index(Request $request): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $estacion = $this->estaciones->deAnio($anio);
        $filtro = $this->filtro($request);

        return view('papeletas.index', [
            'anio' => $anio,
            'estacion' => $estacion,
            'filtro' => $filtro,
            'filtroQuery' => ['anio_cofrade_id' => $anio->id] + array_filter([
                'sitio' => $filtro['sitio'],
                'trono' => $filtro['trono'],
                'pagada' => $filtro['pagada'] === null ? null : (int) $filtro['pagada'],
                'q' => $filtro['texto'],
            ], fn ($valor) => $valor !== null),
            'papeletas' => $this->estaciones->papeletas($estacion, $filtro),
            'solicitudes' => $this->estaciones->solicitudesPendientes($estacion),
            'rechazadas' => $this->estaciones->solicitudesRechazadas($estacion),
            'resumen' => $this->estaciones->resumen($estacion),
            'sitios' => $this->estaciones->sitios(),
            'tronos' => $this->selectores->tronos(),
            'anios' => $this->selectores->anios(),
            'cuentas' => $this->selectores->cuentas(),
        ]);
    }

    public function guardarEstacion(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'fecha' => ['nullable', 'date'],
            'hora_salida' => ['nullable', 'date_format:H:i'],
            'hora_entrada' => ['nullable', 'date_format:H:i'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'solicitudes_desde' => ['nullable', 'date'],
            'solicitudes_hasta' => ['nullable', 'date', 'after_or_equal:solicitudes_desde'],
            'itinerario' => ['nullable', 'string', 'max:5000'],
        ], [], ['solicitudes_desde' => 'inicio del plazo de solicitudes', 'solicitudes_hasta' => 'fin del plazo de solicitudes']);
        $anio = $this->anios->obtener((int) $datos['anio_cofrade_id']);
        $this->estaciones->guardarDatos($this->estaciones->deAnio($anio), $datos);

        return back()->with('ok', 'Datos de la estación de penitencia guardados.');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'numero' => ['required', 'integer', 'min:1'],
            'sitio_cortejo_id' => ['required', 'integer', 'exists:sitios_cortejo,id'],
            'trono_id' => ['nullable', 'integer', 'exists:tronos,id'],
            'tramo' => ['nullable', 'integer', 'between:1,99'],
            'pagada' => ['nullable', 'boolean'],
        ], [], ['numero' => 'nº de hermano', 'sitio_cortejo_id' => 'sitio', 'trono_id' => 'paso']);

        $estacion = $this->estaciones->deAnio($this->anios->obtener((int) $datos['anio_cofrade_id']));
        $papeleta = $this->estaciones->emitir($estacion, $datos);

        return back()->with('ok', "Papeleta nº {$papeleta->numero}: {$papeleta->hermano->nombre_completo} · {$papeleta->sitio->nombre}.");
    }

    public function edit(int $id): View
    {
        return view('papeletas.editar', [
            'papeleta' => $this->estaciones->papeleta($id),
            'sitios' => $this->estaciones->sitios(),
            'tronos' => $this->selectores->tronos(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'numero' => ['nullable', 'integer', 'between:1,99999'],
            'sitio_cortejo_id' => ['required', 'integer', 'exists:sitios_cortejo,id'],
            'trono_id' => ['nullable', 'integer', 'exists:tronos,id'],
            'tramo' => ['nullable', 'integer', 'between:1,99'],
            'orden' => ['nullable', 'integer', 'between:1,999'],
            'importe' => ['required', 'numeric', 'between:0,9999'],
            'pagada' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ], [], ['numero' => 'número de papeleta', 'sitio_cortejo_id' => 'sitio', 'trono_id' => 'paso']);

        $papeleta = $this->estaciones->actualizarPapeleta($this->estaciones->papeleta($id), $datos);

        return redirect()->route('papeletas.index', ['anio_cofrade_id' => $papeleta->estacion->anio_cofrade_id])->with('ok', "Papeleta nº {$papeleta->numero} actualizada.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $papeleta = $this->estaciones->papeleta($id);
        $this->estaciones->eliminarPapeleta($papeleta);

        return back()->with('ok', "Papeleta nº {$papeleta->numero} anulada.");
    }

    public function organizar(Request $request): RedirectResponse
    {
        $request->merge(['antiguos_cerca' => $request->boolean('antiguos_cerca'), 'solo_sin_tramo' => $request->boolean('solo_sin_tramo')]);
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'trono_id' => ['required', 'integer', 'exists:tronos,id'],
            'sitios' => ['required', 'array', 'min:1'],
            'sitios.*' => ['integer', 'exists:sitios_cortejo,id'],
            'tramos' => ['required', 'integer', 'between:1,50'],
            'primer_tramo' => ['required', 'integer', 'between:1,99'],
            'criterio' => ['required', Rule::in(array_keys(EstacionService::CRITERIOS_CORTEJO))],
            'antiguos_cerca' => ['boolean'],
            'solo_sin_tramo' => ['boolean'],
        ], ['sitios.required' => 'Marca al menos un sitio del cortejo.'], ['trono_id' => 'paso', 'tramos' => 'número de tramos', 'primer_tramo' => 'primer tramo']);

        $estacion = $this->estaciones->deAnio($this->anios->obtener((int) $datos['anio_cofrade_id']));
        $resultado = $this->estaciones->organizarCortejo($estacion, [
            'trono_id' => (int) $datos['trono_id'],
            'sitios' => array_values(array_map('intval', $datos['sitios'])),
            'tramos' => (int) $datos['tramos'],
            'primer_tramo' => (int) $datos['primer_tramo'],
            'criterio' => $datos['criterio'],
            'antiguos_cerca' => $datos['antiguos_cerca'],
            'solo_sin_tramo' => $datos['solo_sin_tramo'],
        ]);

        return back()->with('ok', "Cortejo organizado: {$resultado['papeletas']} papeletas repartidas en {$resultado['tramos']} tramos.");
    }

    public function renumerar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'desde' => ['required', 'integer', 'between:1,99999'],
        ], [], ['desde' => 'primer número']);
        $total = $this->estaciones->renumerar($this->estaciones->deAnio($this->anios->obtener((int) $datos['anio_cofrade_id'])), (int) $datos['desde']);

        return back()->with('ok', "Renumeradas {$total} papeletas empezando en el {$datos['desde']}.");
    }

    public function aceptarSolicitud(Request $request, int $id): RedirectResponse
    {
        $tramo = $request->validate(['tramo' => ['nullable', 'integer', 'between:1,99']])['tramo'] ?? null;
        $papeleta = $this->estaciones->aceptarSolicitud($this->estaciones->solicitud($id), $tramo === null ? null : (int) $tramo);

        return back()->with('ok', "Solicitud aceptada: papeleta nº {$papeleta->numero} para {$papeleta->hermano->nombre_completo}.");
    }

    public function aceptarSolicitudes(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'solicitudes' => ['required', 'array', 'min:1'],
            'solicitudes.*' => ['integer'],
        ], ['solicitudes.required' => 'Marca al menos una solicitud.']);
        $estacion = $this->estaciones->deAnio($this->anios->obtener((int) $datos['anio_cofrade_id']));
        [$aceptadas, $errores] = $this->estaciones->aceptarSolicitudes($estacion, array_values(array_map('intval', $datos['solicitudes'])));

        $respuesta = back();
        if ($aceptadas > 0) {
            $respuesta = $respuesta->with('ok', $aceptadas === 1 ? '1 solicitud aceptada.' : "{$aceptadas} solicitudes aceptadas.");
        }

        return $errores === [] ? $respuesta : $respuesta->with('error', 'No se han podido aceptar: '.implode(' · ', $errores));
    }

    public function rechazarSolicitud(Request $request, int $id): RedirectResponse
    {
        $motivo = $request->validate(['motivo' => ['nullable', 'string', 'max:255']])['motivo'] ?? null;
        $solicitud = $this->estaciones->rechazarSolicitud($this->estaciones->solicitud($id), $motivo);

        return back()->with('ok', "Solicitud de {$solicitud->hermano->nombre_completo} rechazada.");
    }

    public function recuperarSolicitud(int $id): RedirectResponse
    {
        $solicitud = $this->estaciones->recuperarSolicitud($this->estaciones->solicitud($id));

        return back()->with('ok', "La solicitud de {$solicitud->hermano->nombre_completo} vuelve a estar pendiente.");
    }

    public function pagar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Marca al menos una papeleta.']);
        $estacion = $this->estaciones->deAnio($this->anios->obtener((int) $datos['anio_cofrade_id']));
        $total = $this->estaciones->marcarPagadas($estacion, array_values(array_map('intval', $datos['ids'])), Carbon::today());

        return back()->with('ok', $total === 1 ? '1 papeleta marcada como pagada.' : "{$total} papeletas marcadas como pagadas.");
    }

    public function costaleros(Request $request): RedirectResponse
    {
        $anio = $this->anios->obtener((int) $request->validate(['anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id']])['anio_cofrade_id']);
        $creadas = $this->estaciones->anadirCostaleros($this->estaciones->deAnio($anio));

        return back()->with('ok', $creadas === 0 ? 'Todos los costaleros ya tenían papeleta.' : "Creadas {$creadas} papeletas de costalero.");
    }

    public function ingreso(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'cuenta_id' => ['required', 'integer', 'exists:cuentas,id'],
        ]);
        $estacion = $this->estaciones->deAnio($this->anios->obtener((int) $datos['anio_cofrade_id']));
        $this->estaciones->registrarIngreso($estacion, (int) $datos['cuenta_id'], $request->user());

        return back()->with('ok', 'Recaudación registrada en tesorería.');
    }

    public function pdf(int $id): Response
    {
        $papeleta = $this->estaciones->papeleta($id);

        return $this->exportador->pdfEnLinea('pdf.papeletas', ['papeletas' => [$papeleta], 'estacion' => $papeleta->estacion], "papeleta-{$papeleta->numero}");
    }

    public function imprimir(Request $request): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $estacion = $this->estaciones->deAnio($anio);

        return $this->exportador->pdfEnLinea('pdf.papeletas', [
            'papeletas' => $this->estaciones->papeletas($estacion, $this->filtro($request))->all(),
            'estacion' => $estacion,
        ], "papeletas-{$anio->anio_inicio}");
    }

    public function cortejo(Request $request): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $estacion = $this->estaciones->deAnio($anio);

        if ($request->query('formato') === 'xlsx') {
            return $this->exportador->xlsx("papeletas {$anio->nombre}", ['Nº papeleta', 'Nº hermano', 'Hermano', 'Sitio', 'Paso', 'Tramo', 'Importe', 'Pagada', 'Teléfono'], $this->estaciones->papeletas($estacion, $this->filtro($request))->map(fn (Papeleta $p) => [
                $p->numero, $p->hermano->numero, $p->hermano->nombre_listado, $p->sitio->nombre, $p->trono?->nombre, $p->tramo, (float) $p->importe, $p->pagada ? 'Sí' : 'No', $p->hermano->telefono,
            ])->all());
        }

        return $this->exportador->pdfEnLinea('pdf.cortejo', [
            'estacion' => $estacion,
            'cortejo' => $this->estaciones->cortejo($estacion),
            'resumen' => $this->estaciones->resumen($estacion),
        ], "cortejo-{$anio->anio_inicio}");
    }

    /** @return array{sitio: ?int, trono: ?int, pagada: ?bool, texto: ?string} */
    private function filtro(Request $request): array
    {
        $pagada = $request->query('pagada');

        return [
            'sitio' => $request->integer('sitio') ?: null,
            'trono' => $request->integer('trono') ?: null,
            'pagada' => $pagada === '1' ? true : ($pagada === '0' ? false : null),
            'texto' => is_string($request->query('q')) && trim($request->query('q')) !== '' ? trim($request->query('q')) : null,
        ];
    }
}
