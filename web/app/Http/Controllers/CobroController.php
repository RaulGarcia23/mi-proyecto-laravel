<?php

namespace App\Http\Controllers;

use App\DTO\FiltroRecibos;
use App\Models\ReciboCuota;
use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\CobroCuotasService;
use App\Services\CuotaService;
use App\Services\ExportadorService;
use App\Services\ImpagoService;
use App\Services\SelectoresService;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CobroController extends Controller
{
    public function __construct(
        private readonly CobroCuotasService $cobros,
        private readonly AnioCofradeService $anios,
        private readonly SelectoresService $selectores,
        private readonly ExportadorService $exportador,
    ) {}

    public function index(Request $request): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $filtro = FiltroRecibos::desdeArray($request->query(), $anio->id);

        return view('cuotas.cobro', [
            'anio' => $anio,
            'anios' => $this->selectores->anios(),
            'filtro' => $filtro,
            'recibos' => $this->cobros->paginar($filtro),
            'resumen' => $this->cobros->resumen($anio),
        ]);
    }

    public function exportar(Request $request): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $recibos = $this->cobros->listar(FiltroRecibos::desdeArray($request->query(), $anio->id));

        return $this->exportador->xlsx("cobro cuotas {$anio->nombre}", ['Recibo', 'Nº', 'Hermano', 'Importe', 'Forma de pago', 'Estado', 'Fecha cobro', 'Devolución', 'Remesa'], $recibos->map(fn (ReciboCuota $r) => [
            $r->numero, $r->hermano->numero, $r->hermano->nombre_listado, (float) $r->importe, $r->formaPagoNombre(), $r->estadoNombre(),
            $r->fecha_cobro?->format('d/m/Y'), $r->motivoDevolucionNombre(), $r->remesa?->referencia,
        ])->all());
    }

    public function generar(Request $request): RedirectResponse
    {
        $anio = $this->anios->obtener((int) $request->validate(['anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id']])['anio_cofrade_id']);
        $creados = $this->cobros->generar($anio);

        return redirect()->route('cuotas.cobro', ['anio_cofrade_id' => $anio->id])
            ->with('ok', $creados === 0 ? 'Todos los hermanos activos ya tenían su recibo.' : "Generados {$creados} recibos de {$anio->nombre}.");
    }

    public function cobrar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'forma_pago' => ['nullable', Rule::in(array_keys(ReciboCuota::FORMAS_PAGO))],
        ], ['ids.required' => 'Marca al menos un recibo.']);

        $total = $this->cobros->marcarCobrados(array_values(array_map('intval', $datos['ids'])), Carbon::parse($datos['fecha']), $datos['forma_pago'] ?? null);

        return back()->with('ok', $total === 1 ? '1 recibo marcado como cobrado.' : "{$total} recibos marcados como cobrados.");
    }

    public function devolver(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'motivo' => ['required', Rule::in(array_keys(ReciboCuota::MOTIVOS_DEVOLUCION))],
        ]);
        $recibo = $this->cobros->devolver($this->cobros->obtener($id), Carbon::parse($datos['fecha']), $datos['motivo']);

        return back()->with('ok', "Recibo {$recibo->numero} marcado como devuelto.");
    }

    public function anular(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['observaciones' => ['nullable', 'string', 'max:255']]);
        $recibo = $this->cobros->anular($this->cobros->obtener($id), $datos['observaciones'] ?? null);

        return back()->with('ok', "Recibo {$recibo->numero} anulado.");
    }

    public function pendiente(int $id): RedirectResponse
    {
        $recibo = $this->cobros->aPendiente($this->cobros->obtener($id));

        return back()->with('ok', "Recibo {$recibo->numero} vuelve a estar pendiente.");
    }

    public function importe(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'importe' => ['required', 'numeric', 'between:0,9999'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);
        $recibo = $this->cobros->cambiarImporte($this->cobros->obtener($id), (float) $datos['importe'], $datos['observaciones'] ?? null);

        return back()->with('ok', "Recibo {$recibo->numero}: nuevo importe ".Moneda::formatear($recibo->importe).'.');
    }

    public function formaPago(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['forma_pago' => ['required', Rule::in(array_keys(ReciboCuota::FORMAS_PAGO))]]);
        $recibo = $this->cobros->cambiarFormaPago($this->cobros->obtener($id), $datos['forma_pago']);

        return back()->with('ok', "Recibo {$recibo->numero}: {$recibo->formaPagoNombre()}.");
    }

    public function morosos(Request $request, ImpagoService $impagos): View|Response
    {
        $actual = $this->anios->actual();
        $incluirActual = $request->boolean('incluir_actual');
        $minimoAnios = max(1, min(20, $request->integer('anios', 1)));
        $morosos = $impagos->morosos($incluirActual ? null : $actual, $minimoAnios);
        $formato = $request->query('formato');

        if ($formato === 'xlsx') {
            $filas = [];
            foreach ($morosos as $moroso) {
                foreach ($moroso['recibos'] as $recibo) {
                    $filas[] = [$moroso['hermano']->numero, $moroso['hermano']->nombre_listado, $moroso['hermano']->telefono, $recibo->numero, $recibo->anioCofrade->nombre, $recibo->estadoNombre(), $recibo->motivoDevolucionNombre(), (float) $recibo->importe, $moroso['total']];
                }
            }

            return $this->exportador->xlsx('recibos pendientes '.now()->format('Y-m-d'), ['Nº', 'Hermano', 'Teléfono', 'Recibo', 'Año', 'Estado', 'Motivo devolución', 'Importe', 'Deuda total'], $filas);
        }

        if ($formato === 'pdf') {
            return $this->exportador->pdfEnLinea('pdf.morosos', ['morosos' => $morosos, 'incluirActual' => $incluirActual, 'actual' => $actual], 'recibos-pendientes-'.now()->format('Y-m-d'));
        }

        return view('cuotas.morosos', [
            'morosos' => $morosos,
            'incluirActual' => $incluirActual,
            'actual' => $actual,
            'minimoAnios' => $minimoAnios,
            'causas' => $this->selectores->causasBaja(),
            'causaSugerida' => $impagos->causaSugerida(),
        ]);
    }

    public function cartasImpago(Request $request, ImpagoService $impagos, ActaService $actas): Response
    {
        $datos = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Marca al menos un hermano.']);

        return $this->exportador->pdfEnLinea('pdf.carta-impago', [
            'cartas' => $impagos->cartas(array_values(array_map('intval', $datos['ids']))),
            'firmantes' => $actas->firmantesDeAnio($this->anios->actual()),
        ], 'cartas-aviso-impago-'.now()->format('Y-m-d'));
    }

    public function bajaImpago(Request $request, ImpagoService $impagos): RedirectResponse
    {
        $datos = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'fecha_baja' => ['required', 'date', 'before_or_equal:today'],
            'causa_baja_id' => ['required', 'integer', 'exists:causas_baja,id'],
            'anular_recibos' => ['nullable', 'boolean'],
        ], ['ids.required' => 'Marca al menos un hermano.'], ['fecha_baja' => 'fecha de baja', 'causa_baja_id' => 'causa de la baja']);

        $total = $impagos->darDeBaja(array_values(array_map('intval', $datos['ids'])), Carbon::parse($datos['fecha_baja']), (int) $datos['causa_baja_id'], (bool) ($datos['anular_recibos'] ?? false));

        return back()->with('ok', $total === 1 ? '1 hermano dado de baja.' : "{$total} hermanos dados de baja.");
    }

    public function justificante(int $id, ActaService $actas): Response
    {
        $recibo = $this->cobros->paraJustificante($id);

        return $this->exportador->pdfEnLinea('pdf.justificante-cuota', [
            'recibo' => $recibo,
            'tesorero' => $actas->tesoreroDeAnio($this->anios->actual()),
        ], "justificante-cuota-{$recibo->numero}");
    }

    public function mayoria(Request $request, CuotaService $cuotas): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return $this->exportador->xlsx("pasan a cuota de mayor {$anio->nombre}", ['Nº', 'Hermano', 'Fecha de nacimiento', 'Cumple', 'Teléfono', 'Domicilio'], $cuotas->cumplenMayoria($anio)->map(fn (array $f) => [
            $f['hermano']->numero, $f['hermano']->nombre_listado, $f['hermano']->fecha_nacimiento?->format('d/m/Y'), $f['fecha']->format('d/m/Y'), $f['hermano']->telefono, $f['hermano']->domicilio,
        ])->all());
    }
}
