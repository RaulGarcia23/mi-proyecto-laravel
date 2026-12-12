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

    public function show(int $id, SelectoresService $selectores): View
    {
        $sorteo = $this->loteria->obtener($id);

        return view('loteria.show', [
            'sorteo' => $sorteo,
            'resumen' => $this->loteria->resumen($sorteo),
            'cuentas' => $selectores->cuentas(),
        ]);
    }

    public function edit(int $id): View
    {
        return view('loteria.formulario', ['sorteo' => $this->loteria->obtener($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $sorteo = $this->loteria->actualizar($this->loteria->obtener($id), $this->validar($request));

        return redirect()->route('loteria.show', $sorteo->id)->with('ok', 'Sorteo actualizado.');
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
        ]);
        $total = $this->loteria->generarTalonarios($this->loteria->obtener($id), (int) $datos['cantidad'], (int) $datos['participaciones']);

        return back()->with('ok', "Creados {$total} talonarios.");
    }

    public function entregar(Request $request, int $talonarioId): RedirectResponse
    {
        $datos = $request->validate([
            'numero_hermano' => ['nullable', 'integer', 'min:1'],
            'responsable' => ['nullable', 'string', 'max:150'],
            'fecha_entrega' => ['nullable', 'date'],
        ], [], ['numero_hermano' => 'nº de hermano']);
        $talonario = $this->loteria->entregar($this->loteria->talonario($talonarioId), $datos);

        return back()->with('ok', "Talonario {$talonario->numero} entregado.");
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
