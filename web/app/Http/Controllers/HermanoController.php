<?php

namespace App\Http\Controllers;

use App\DTO\FiltroHermanos;
use App\Http\Requests\BajaHermanoRequest;
use App\Http\Requests\HermanoRequest;
use App\Models\Hermano;
use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\EstacionService;
use App\Services\ExportadorService;
use App\Services\HermanoService;
use App\Services\PortalService;
use App\Services\ProteccionDatosService;
use App\Services\SelectoresService;
use App\Services\SolicitudAltaService;
use App\Services\SolicitudBajaService;
use App\Services\TunicaService;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HermanoController extends Controller
{
    public function __construct(
        private readonly HermanoService $hermanos,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request): View
    {
        $usuario = $request->user();
        if ($usuario !== null && $usuario->cannot('hermanos.ver')) {
            return view('hermanos.familia', ['familia' => $this->hermanos->familiaDe($usuario->hermano_id ?? null), 'propioId' => $usuario->hermano_id ?? null]);
        }

        $filtro = FiltroHermanos::desdeArray($request->query());

        return view('hermanos.index', [
            'hermanos' => $this->hermanos->paginar($filtro),
            'filtro' => $filtro,
        ] + $this->selectores->paraHermano());
    }

    public function buscar(Request $request): JsonResponse
    {
        $filtro = new FiltroHermanos(texto: (string) $request->query('q', ''));
        $resultado = $this->hermanos->listar($filtro)->take(20)->map(fn (Hermano $h) => [
            'id' => $h->id,
            'numero' => $h->numero,
            'texto' => "{$h->numero} · {$h->nombre_listado}",
        ])->values();

        return response()->json($resultado);
    }

    public function create(Request $request, AnioCofradeService $anios, SolicitudAltaService $altas): View
    {
        $solicitud = $request->filled('solicitud') ? $altas->pendiente($request->integer('solicitud')) : null;

        $hermano = new Hermano([
            'sexo' => 'H',
            'provincia' => 'Jaén',
            'anio_alta_id' => $anios->actual()->id,
            'fecha_alta' => Carbon::today(),
        ] + ($solicitud ? $altas->datosParaHermano($solicitud) : []));

        return view('hermanos.formulario', [
            'hermano' => $hermano,
            'solicitudAlta' => $solicitud,
            'siguienteNumero' => $this->hermanos->siguienteNumero(),
            'cabezasFamilia' => $this->hermanos->cabezasDeFamilia(),
        ] + $this->selectores->paraHermano());
    }

    public function store(HermanoRequest $request, SolicitudAltaService $altas): RedirectResponse
    {
        $hermano = $this->hermanos->crear($request->validated());
        if ($request->filled('solicitud_alta_id')) {
            $altas->marcarAlta($request->integer('solicitud_alta_id'), $hermano);
        }

        return redirect()->route('hermanos.show', $hermano->id)->with('ok', "Hermano nº {$hermano->numero} dado de alta.");
    }

    public function show(Request $request, int $id, TunicaService $tunicas, PortalService $portal, UsuarioService $usuarios, SolicitudBajaService $bajas, EstacionService $estaciones): View
    {
        $usuario = $request->user();
        if ($usuario !== null && $usuario->cannot('hermanos.ver')) {
            abort_unless($this->hermanos->familiaDe($usuario->hermano_id ?? null)->contains('id', $id), 403);
        }

        $hermano = $this->hermanos->obtenerFicha($id);
        $cuenta = $portal->cuentaDe($hermano);
        $usuario = $usuario?->can('usuarios.gestionar') ? $usuarios->deHermano($hermano) : null;

        return view('hermanos.show', [
            'hermano' => $hermano,
            'historial' => $this->hermanos->historial($hermano),
            'causasBaja' => $this->selectores->causasBaja(),
            'tunicas' => $tunicas->deHermano($hermano->id),
            'cuentaPortal' => $cuenta,
            'accesosPortal' => $cuenta ? $portal->actividad($cuenta) : collect(),
            'rolGestion' => $usuarios->rolDe($usuario),
            'usuarioGestion' => $usuario,
            'solicitudBaja' => $bajas->pendienteDe($hermano),
            'recibos' => $request->user()?->can('cuotas.ver') ? $portal->recibos($hermano) : collect(),
            'papeletas' => $estaciones->historialDe($hermano->id),
        ]);
    }

    public function incompletas(Request $request): View
    {
        $falta = $request->query('falta');
        $falta = is_string($falta) && array_key_exists($falta, HermanoService::FALTAS) ? $falta : null;

        return view('hermanos.incompletas', $this->hermanos->incompletas($falta) + ['falta' => $falta]);
    }

    public function ficha(int $id, ExportadorService $exportador): Response
    {
        $hermano = $this->hermanos->obtenerFicha($id);

        return $exportador->pdfEnLinea('pdf.ficha-hermano', ['hermano' => $hermano], "ficha-hermano-{$hermano->numero}");
    }

    public function carnet(int $id, ExportadorService $exportador, AnioCofradeService $anios): Response
    {
        $hermano = $this->hermanos->obtenerFicha($id);

        return $exportador->pdfEnLinea('pdf.carnet-hermano', ['hermano' => $hermano, 'anio' => $anios->actual()], "carnet-hermano-{$hermano->numero}");
    }

    public function certificado(int $id, ExportadorService $exportador, ActaService $actas, AnioCofradeService $anios): Response
    {
        $hermano = $this->hermanos->obtenerFicha($id);

        return $exportador->pdfEnLinea('pdf.certificado-hermano', [
            'hermano' => $hermano,
            'antiguedad' => $this->hermanos->antiguedad($hermano, $hermano->baja ? $hermano->fecha_baja : null),
            'firmantes' => $actas->firmantesDeAnio($anios->actual()),
        ], "certificado-hermano-{$hermano->numero}");
    }

    public function fichas(Request $request, ExportadorService $exportador): Response
    {
        $datos = $request->validate([
            'desde' => ['required', 'integer', 'min:1'],
            'hasta' => ['required', 'integer', 'gte:desde'],
            'bajas' => ['nullable', 'boolean'],
        ], [], ['desde' => 'número inicial', 'hasta' => 'número final']);

        $hermanos = $this->hermanos->fichasPorNumero((int) $datos['desde'], (int) $datos['hasta'], (bool) ($datos['bajas'] ?? false));

        return $exportador->pdfEnLinea('pdf.fichas-hermanos', ['hermanos' => $hermanos], "fichas {$datos['desde']}-{$datos['hasta']}");
    }

    public function libroRegistro(ExportadorService $exportador, AnioCofradeService $anios, ActaService $actas): Response
    {
        $hermanos = $this->hermanos->listar(new FiltroHermanos(estado: 'todos', orden: 'numerico'));

        return $exportador->pdfEnLinea('pdf.libro-registro', [
            'hermanos' => $hermanos,
            'firmantes' => $actas->firmantesDeAnio($anios->actual()),
            'fecha' => Carbon::today(),
        ], 'libro registro de hermanos '.now()->format('Y-m-d'), 'landscape');
    }

    public function solicitud(ExportadorService $exportador, ?int $id = null): Response
    {
        $hermano = $id === null ? null : $this->hermanos->obtenerFicha($id);

        return $exportador->pdfEnLinea('pdf.solicitud-alta', [
            'hermano' => $hermano,
        ], 'alta de hermano'.($hermano ? " {$hermano->numero}" : ''));
    }

    public function edit(int $id): View
    {
        return view('hermanos.formulario', [
            'hermano' => $this->hermanos->obtener($id),
            'siguienteNumero' => null,
            'cabezasFamilia' => $this->hermanos->cabezasDeFamilia(),
        ] + $this->selectores->paraHermano());
    }

    public function update(HermanoRequest $request, int $id): RedirectResponse
    {
        $hermano = $this->hermanos->actualizar($this->hermanos->obtener($id), $request->validated());

        return redirect()->route('hermanos.show', $hermano->id)->with('ok', 'Datos actualizados.');
    }

    public function baja(BajaHermanoRequest $request, int $id, SolicitudBajaService $bajas, UsuarioService $usuarios): RedirectResponse
    {
        $hermano = $this->hermanos->obtener($id);
        $acceso = $usuarios->deHermano($hermano);
        if ($acceso !== null) {
            $usuarios->comprobarEliminable($acceso, $request->user());
        }

        $hermano = $this->hermanos->darDeBaja(
            $hermano,
            Carbon::parse($request->validated('fecha_baja')),
            (int) $request->validated('causa_baja_id'),
        );
        $bajas->tramitarPendienteDe($hermano);
        if ($acceso !== null) {
            $usuarios->eliminar($acceso, $request->user());
        }

        $mensaje = 'Hermano dado de baja.'.($acceso !== null ? ' También se le ha quitado el acceso a la gestión.' : '');
        if ($request->boolean('volver_solicitudes')) {
            return redirect()->route('hermanos.solicitudes-alta')->with('ok', "{$hermano->nombre_completo}: {$mensaje}");
        }

        return redirect()->route('hermanos.show', $hermano->id)->with('ok', $mensaje);
    }

    public function reactivar(int $id): RedirectResponse
    {
        $hermano = $this->hermanos->reactivar($this->hermanos->obtener($id));

        return redirect()->route('hermanos.show', $hermano->id)->with('ok', 'Hermano reactivado.');
    }

    public function destroy(int $id, ProteccionDatosService $proteccion): RedirectResponse
    {
        $hermano = $this->hermanos->obtener($id);
        $numero = $hermano->numero;
        $proteccion->eliminarFicha($hermano);

        return redirect()->route('hermanos.index')->with('ok', "Ficha nº {$numero} eliminada.");
    }
}
