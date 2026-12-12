<?php

namespace App\Http\Controllers;

use App\Models\SorteoLoteria;
use App\Models\Talonario;
use App\Services\ExportadorService;
use App\Services\LoteriaService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LoteriaController extends Controller
{
    public function __construct(private readonly LoteriaService $loteria) {}

    public function index(): View
    {
        return view('loteria.index', ['sorteos' => $this->loteria->listar()]);
    }

    public function create(): View
    {
        return view('loteria.formulario', ['sorteo' => new SorteoLoteria([
            'nombre' => 'Lotería de Navidad '.now()->year,
            'fecha_sorteo' => Carbon::create(now()->year, 12, 22),
            'precio' => 5,
            'donativo' => 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $sorteo = $this->loteria->crear($this->validar($request));

        return redirect()->route('loteria.show', $sorteo->id)->with('ok', 'Sorteo creado. Ahora genera los talonarios.');
    }

    public function show(Request $request, int $id, SelectoresService $selectores): View
    {
        $sorteo = $this->loteria->obtener($id);

        return view('loteria.show', [
            'sorteo' => $sorteo,
            'resumen' => $this->loteria->resumen($sorteo),
            'cuentas' => $selectores->cuentas(),
            'siguiente' => $this->loteria->siguienteTalonario($sorteo),
            'hermanos' => $request->user()?->can('loteria.editar') ? $this->loteria->hermanosParaEntregar() : collect(),
        ]);
    }

    public function edit(int $id): View
    {
        return view('loteria.formulario', ['sorteo' => $this->loteria->obtener($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $total = $request->validate(['talonarios' => ['nullable', 'integer', 'between:0,1000']], [], ['talonarios' => 'número de talonarios'])['talonarios'] ?? null;
        $datos = $this->validar($request);
        $sorteo = $this->loteria->obtener($id);
        $diferencia = $total === null ? 0 : $this->loteria->ajustarCantidad($sorteo, (int) $total);
        $sorteo = $this->loteria->actualizar($sorteo, $datos);

        $mensaje = match (true) {
            $diferencia > 0 => "Sorteo actualizado. Añadidos {$diferencia} talonarios.",
            $diferencia < 0 => 'Sorteo actualizado. Quitados '.abs($diferencia).' talonarios.',
            default => 'Sorteo actualizado.',
        };

        return redirect()->route('loteria.show', $sorteo->id)->with('ok', $mensaje);
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->loteria->eliminar($this->loteria->obtener($id));

        return redirect()->route('loteria.index')->with('ok', 'Sorteo eliminado.');
    }

    public function generar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'between:1,500'],
            'participaciones' => ['required', 'integer', 'between:1,500'],
            'desde' => ['nullable', 'integer', 'between:1,999999'],
        ], [], ['desde' => 'primer número']);
        $desde = isset($datos['desde']) ? (int) $datos['desde'] : null;
        $total = $this->loteria->generarTalonarios($this->loteria->obtener($id), (int) $datos['cantidad'], (int) $datos['participaciones'], $desde);

        return back()->with('ok', "Creados {$total} talonarios.");
    }

    public function actualizarTalonario(Request $request, int $talonarioId): RedirectResponse
    {
        $datos = $request->validate([
            'numero' => ['required', 'integer', 'between:1,999999'],
            'participaciones' => ['required', 'integer', 'between:1,500'],
        ], [], ['numero' => 'número del talonario']);
        $talonario = $this->loteria->cambiarTalonario($this->loteria->talonario($talonarioId), (int) $datos['numero'], (int) $datos['participaciones']);

        return back()->with('ok', "Talonario nº {$talonario->numero} guardado.");
    }

    public function eliminarTalonario(int $talonarioId): RedirectResponse
    {
        $talonario = $this->loteria->talonario($talonarioId);
        $this->loteria->eliminarTalonario($talonario);

        return back()->with('ok', "Talonario nº {$talonario->numero} eliminado.");
    }

    public function eliminarTalonarios(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Marca al menos un talonario.']);
        $total = $this->loteria->eliminarTalonarios($this->loteria->obtener($id), array_values(array_map('intval', $datos['ids'])));

        return back()->with('ok', $total === 1 ? '1 talonario eliminado.' : "{$total} talonarios eliminados.");
    }

    public function renumerar(Request $request, int $id): RedirectResponse
    {
        $desde = (int) $request->validate(['desde' => ['required', 'integer', 'between:1,999999']], [], ['desde' => 'primer número'])['desde'];
        $total = $this->loteria->renumerar($this->loteria->obtener($id), $desde);

        return back()->with('ok', "Renumerados {$total} talonarios empezando en el {$desde}.");
    }

    public function entregar(Request $request, int $talonarioId): RedirectResponse
    {
        $datos = $request->validate($this->reglasEntrega(), [], ['numero_hermano' => 'nº de hermano', 'hermano_id' => 'hermano']);
        $talonario = $this->loteria->entregar($this->loteria->talonario($talonarioId), $datos);

        return back()->with('ok', "Talonario {$talonario->numero} entregado.");
    }

    public function entregarVarios(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate($this->reglasEntrega() + [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Marca al menos un talonario.'], ['numero_hermano' => 'nº de hermano', 'hermano_id' => 'hermano']);
        $total = $this->loteria->entregarVarios($this->loteria->obtener($id), array_values(array_map('intval', $datos['ids'])), $datos);

        return back()->with('ok', $total === 1 ? '1 talonario entregado.' : "{$total} talonarios entregados.");
    }

    public function liquidar(Request $request, int $talonarioId): RedirectResponse
    {
        $datos = $request->validate([
            'devueltas' => ['required', 'integer', 'min:0'],
            'liquidado' => ['required', 'numeric', 'min:0', 'max:999999'],
            'fecha_liquidacion' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['devueltas' => 'participaciones devueltas', 'liquidado' => 'importe entregado']);
        $talonario = $this->loteria->liquidar($this->loteria->talonario($talonarioId), (int) $datos['devueltas'], (float) $datos['liquidado'], Carbon::parse($datos['fecha_liquidacion']));

        return back()->with('ok', "Talonario {$talonario->numero} liquidado.");
    }

    public function deshacerLiquidacion(int $talonarioId): RedirectResponse
    {
        $talonario = $this->loteria->deshacerLiquidacion($this->loteria->talonario($talonarioId));

        return back()->with('ok', "Talonario {$talonario->numero}: liquidación deshecha.");
    }

    public function anular(int $talonarioId): RedirectResponse
    {
        $talonario = $this->loteria->anularEntrega($this->loteria->talonario($talonarioId));

        return back()->with('ok', "Talonario {$talonario->numero} vuelve a estar disponible.");
    }

    public function ingreso(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['cuenta_id' => ['required', 'integer', 'exists:cuentas,id']]);
        $this->loteria->registrarIngreso($this->loteria->obtener($id), (int) $datos['cuenta_id'], $request->user());

        return back()->with('ok', 'Dinero de la lotería registrado en tesorería.');
    }

    public function exportar(Request $request, int $id, ExportadorService $exportador): Response
    {
        $sorteo = $this->loteria->obtener($id);
        $precio = (float) $sorteo->precio;

        if ($request->query('formato') === 'xlsx') {
            return $exportador->xlsx($sorteo->nombre, ['Talonario', 'Participaciones', 'Responsable', 'Nº hermano', 'Entregado', 'Devueltas', 'Vendidas', 'A liquidar', 'Liquidado', 'Pendiente'], $sorteo->talonarios->map(fn (Talonario $t) => [
                $t->numero, $t->participaciones, $t->nombreResponsable(), $t->hermano?->numero, $t->fecha_entrega?->format('d/m/Y'),
                $t->devueltas, $t->entregado() ? $t->vendidas() : null, $t->entregado() ? $t->aLiquidar($precio) : null, (float) $t->liquidado, $t->entregado() ? $t->pendiente($precio) : null,
            ])->all());
        }

        return $exportador->pdfEnLinea('pdf.loteria', ['sorteo' => $sorteo, 'resumen' => $this->loteria->resumen($sorteo)], 'loteria-'.$sorteo->id);
    }

    /** @return array<string, list<string>> */
    private function reglasEntrega(): array
    {
        return [
            'hermano_id' => ['nullable', 'integer', 'exists:hermanos,id'],
            'numero_hermano' => ['nullable', 'integer', 'min:1'],
            'responsable' => ['nullable', 'string', 'max:150'],
            'fecha_entrega' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'fecha_sorteo' => ['nullable', 'date'],
            'numeros' => ['nullable', 'string', 'max:100'],
            'precio' => ['required', 'numeric', 'min:0.5', 'max:1000'],
            'donativo' => ['required', 'numeric', 'min:0', 'lte:precio'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ], [], ['precio' => 'precio de la participación', 'donativo' => 'donativo por participación', 'numeros' => 'números jugados']);
    }
}
