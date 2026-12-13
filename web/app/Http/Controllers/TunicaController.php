<?php

namespace App\Http\Controllers;

use App\Models\PrestamoTunica;
use App\Models\SolicitudTunica;
use App\Models\Tunica;
use App\Services\ExportadorService;
use App\Services\SolicitudTunicaService;
use App\Services\TunicaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TunicaController extends Controller
{
    public function __construct(private readonly TunicaService $tunicas) {}

    public function index(Request $request, SolicitudTunicaService $solicitudes): View
    {
        $filtro = $this->filtro($request);

        return view('tunicas.index', [
            'tunicas' => $this->tunicas->listar($filtro),
            'filtro' => $filtro,
            'resumen' => $this->tunicas->resumen(),
            'tallas' => $this->tunicas->tallas(),
            'fianzas' => $this->tunicas->fianzasPendientes(),
            'solicitudes' => $solicitudes->pendientes(),
        ]);
    }

    public function cerrarSolicitud(int $id, string $estado, SolicitudTunicaService $solicitudes): RedirectResponse
    {
        $solicitud = $solicitudes->cerrar($id, $estado);

        return back()->with('ok', "Petición de túnica de {$solicitud->hermano->nombre_completo}: ".mb_strtolower(SolicitudTunica::ESTADOS[$estado]).'.');
    }

    public function create(): View
    {
        return view('tunicas.formulario', [
            'tunica' => new Tunica(['codigo' => $this->tunicas->siguienteCodigo()]),
            'tallas' => $this->tunicas->tallas(),
            'tipos' => $this->tunicas->tipos(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request, true);
        $cantidad = (int) ($datos['cantidad'] ?? 1);

        if ($cantidad > 1) {
            $this->tunicas->crearVarias($cantidad, $datos['talla'], $datos['tipo'] ?? null);

            return redirect()->route('tunicas.index', ['talla' => $datos['talla']])->with('ok', "Añadidas {$cantidad} túnicas de talla {$datos['talla']}.");
        }

        unset($datos['cantidad']);
        $tunica = $this->tunicas->crear($datos);

        return redirect()->route('tunicas.show', $tunica->id)->with('ok', "Túnica {$tunica->codigo} añadida.");
    }

    public function show(int $id): View
    {
        return view('tunicas.show', ['tunica' => $this->tunicas->obtener($id)]);
    }

    public function edit(int $id): View
    {
        return view('tunicas.formulario', [
            'tunica' => $this->tunicas->obtener($id),
            'tallas' => $this->tunicas->tallas(),
            'tipos' => $this->tunicas->tipos(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $tunica = $this->tunicas->actualizar($this->tunicas->obtener($id), $this->validar($request, false));

        return redirect()->route('tunicas.show', $tunica->id)->with('ok', 'Túnica actualizada.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $tunica = $this->tunicas->obtener($id);
        $this->tunicas->eliminar($tunica);

        return redirect()->route('tunicas.index')->with('ok', "Túnica {$tunica->codigo} eliminada.");
    }

    public function prestar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'numero' => ['required', 'integer', 'min:1'],
            'fecha_entrega' => ['nullable', 'date', 'before_or_equal:today'],
            'fianza' => ['nullable', 'numeric', 'between:0,9999'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['numero' => 'nº de hermano', 'fecha_entrega' => 'fecha de entrega']);

        $prestamo = $this->tunicas->prestar($this->tunicas->obtener($id), $datos);

        return back()->with('ok', "Túnica {$prestamo->tunica->codigo} entregada a {$prestamo->hermano->nombre_completo}.");
    }

    public function devolver(Request $request, int $prestamoId): RedirectResponse
    {
        $datos = $request->validate([
            'fecha_devolucion' => ['required', 'date', 'before_or_equal:today'],
            'fianza_devuelta' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['fecha_devolucion' => 'fecha de devolución']);

        $prestamo = $this->tunicas->devolver(
            $this->tunicas->prestamo($prestamoId),
            Carbon::parse($datos['fecha_devolucion']),
            (bool) ($datos['fianza_devuelta'] ?? false),
            $datos['observaciones'] ?? null,
        );

        return back()->with('ok', "Túnica {$prestamo->tunica->codigo} devuelta.");
    }

    public function fianza(int $prestamoId): RedirectResponse
    {
        $this->tunicas->devolverFianza($this->tunicas->prestamo($prestamoId));

        return back()->with('ok', 'Fianza devuelta.');
    }

    public function actualizarPrestamo(Request $request, int $prestamoId): RedirectResponse
    {
        $request->merge(['fianza_devuelta' => $request->boolean('fianza_devuelta')]);
        $datos = $request->validate([
            'fecha_entrega' => ['required', 'date', 'before_or_equal:today'],
            'fecha_devolucion' => ['nullable', 'date', 'before_or_equal:today'],
            'fianza' => ['nullable', 'numeric', 'between:0,9999'],
            'fianza_devuelta' => ['boolean'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['fecha_entrega' => 'fecha de entrega', 'fecha_devolucion' => 'fecha de devolución']);

        $this->tunicas->corregirPrestamo($this->tunicas->prestamo($prestamoId), $datos);

        return back()->with('ok', 'Préstamo corregido.');
    }

    public function eliminarPrestamo(int $prestamoId): RedirectResponse
    {
        $this->tunicas->eliminarPrestamo($this->tunicas->prestamo($prestamoId));

        return back()->with('ok', 'Préstamo eliminado.');
    }

    public function prestadas(Request $request, ExportadorService $exportador): Response
    {
        $prestamos = $this->tunicas->prestadas();

        if ($request->query('formato') === 'xlsx') {
            return $exportador->xlsx('tunicas prestadas '.now()->format('Y-m-d'), ['Túnica', 'Talla', 'Tipo', 'Nº hermano', 'Hermano', 'Teléfono', 'Entregada', 'Año', 'Fianza', 'Fianza devuelta'], $prestamos->map(fn (PrestamoTunica $p) => [
                $p->tunica->codigo, $p->tunica->talla, $p->tunica->tipo, $p->hermano->numero, $p->hermano->nombre_listado, $p->hermano->telefono,
                $p->fecha_entrega->format('d/m/Y'), $p->anioCofrade->nombre, (float) $p->fianza, $p->fianza_devuelta ? 'Sí' : 'No',
            ])->all());
        }

        return $exportador->pdfEnLinea('pdf.tunicas', ['prestamos' => $prestamos], 'tunicas-prestadas-'.now()->format('Y-m-d'));
    }

    /** @return array{talla: ?string, estado: ?string, prestadas: ?bool, texto: ?string} */
    private function filtro(Request $request): array
    {
        $prestadas = $request->query('prestadas');
        $texto = $request->query('q');
        $talla = $request->query('talla');
        $estado = $request->query('estado');

        return [
            'talla' => is_string($talla) && $talla !== '' ? $talla : null,
            'estado' => is_string($estado) && array_key_exists($estado, Tunica::ESTADOS) ? $estado : null,
            'prestadas' => $prestadas === '1' ? true : ($prestadas === '0' ? false : null),
            'texto' => is_string($texto) && trim($texto) !== '' ? trim($texto) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, bool $nueva): array
    {
        return $request->validate([
            'codigo' => ['nullable', 'string', 'max:20'],
            'talla' => ['required', 'string', 'max:20'],
            'tipo' => ['nullable', 'string', 'max:60'],
            'estado' => [$nueva ? 'nullable' : 'required', Rule::in(array_keys(Tunica::ESTADOS))],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'cantidad' => [$nueva ? 'nullable' : 'prohibited', 'integer', 'between:1,200'],
        ], [], ['codigo' => 'código', 'cantidad' => 'cantidad de túnicas']);
    }
}
