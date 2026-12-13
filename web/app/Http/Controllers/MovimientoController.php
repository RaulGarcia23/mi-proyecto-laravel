<?php

namespace App\Http\Controllers;

use App\DTO\FiltroMovimientos;
use App\Http\Requests\MovimientoRequest;
use App\Models\Movimiento;
use App\Services\AlmacenamientoService;
use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use App\Services\TesoreriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MovimientoController extends Controller
{
    public function __construct(
        private readonly TesoreriaService $tesoreria,
        private readonly SelectoresService $selectores,
        private readonly AnioCofradeService $anios,
    ) {}

    public function index(Request $request): View
    {
        $filtro = $this->filtro($request);

        return view('tesoreria.movimientos.index', [
            'movimientos' => $this->tesoreria->paginar($filtro),
            'totales' => $this->tesoreria->totales($filtro),
            'filtro' => $filtro,
        ] + $this->selectores->paraTesoreria());
    }

    public function exportar(Request $request, ExportadorService $exportador): Response
    {
        $filtro = $this->filtro($request);
        $movimientos = $this->tesoreria->listar($filtro);
        $nombre = 'movimientos '.now()->format('Y-m-d');

        if ($request->query('formato') === 'pdf') {
            return $exportador->pdf('pdf.movimientos', [
                'movimientos' => $movimientos,
                'totales' => $this->tesoreria->totales($filtro),
            ], $nombre, 'landscape');
        }

        return $exportador->xlsx($nombre, ['Fecha', 'Tipo', 'Concepto', 'Categoría', 'Cuenta', 'Proveedor', 'Nº factura', 'Base', '% IVA', 'IVA', 'Total', 'Estado'],
            $movimientos->map(fn (Movimiento $m) => [
                $m->fecha->format('d/m/Y'),
                Movimiento::TIPOS[$m->tipo] ?? $m->tipo,
                $m->concepto,
                $m->categoria->nombre,
                $m->cuenta->nombre,
                $m->proveedor?->nombre,
                $m->numero_factura,
                $m->base_imponible === null ? null : (float) $m->base_imponible,
                $m->iva_porcentaje === null ? null : (float) $m->iva_porcentaje,
                $m->iva_importe === null ? null : (float) $m->iva_importe,
                $m->importeConSigno(),
                Movimiento::ESTADOS[$m->estado] ?? $m->estado,
            ])->all());
    }

    public function create(Request $request): View
    {
        $tipo = $request->query('tipo') === 'ingreso' ? 'ingreso' : 'gasto';

        return $this->formulario(new Movimiento([
            'tipo' => $tipo,
            'fecha' => Carbon::today(),
            'estado' => 'pagado',
            'con_iva' => false,
            'iva_porcentaje' => 21,
        ]));
    }

    public function store(MovimientoRequest $request): RedirectResponse
    {
        $movimiento = $this->tesoreria->crear($request->safe()->except(['factura', 'quitar_factura']), $request->file('factura'), $request->user());

        return redirect()->route('tesoreria.movimientos.show', $movimiento->id)->with('ok', (Movimiento::TIPOS[$movimiento->tipo] ?? 'Movimiento').' registrado.');
    }

    public function show(int $id): View
    {
        return view('tesoreria.movimientos.show', ['movimiento' => $this->tesoreria->obtener($id)]);
    }

    public function factura(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        $movimiento = $this->tesoreria->obtener($id);
        $ruta = $this->tesoreria->rutaFactura($movimiento);
        abort_if($ruta === null, 404);

        return $almacenamiento->respuesta($ruta, 'private, no-store', (string) $movimiento->factura_nombre);
    }

    public function edit(int $id): View
    {
        return $this->formulario($this->tesoreria->obtener($id));
    }

    public function update(MovimientoRequest $request, int $id): RedirectResponse
    {
        $movimiento = $this->tesoreria->actualizar(
            $this->tesoreria->obtener($id),
            $request->safe()->except(['factura', 'quitar_factura']),
            $request->file('factura'),
            $request->boolean('quitar_factura'),
        );

        return redirect()->route('tesoreria.movimientos.show', $movimiento->id)->with('ok', 'Movimiento actualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->tesoreria->eliminar($this->tesoreria->obtener($id));

        return redirect()->route('tesoreria.movimientos.index')->with('ok', 'Movimiento eliminado.');
    }

    public function marcarPagados(Request $request): RedirectResponse
    {
        $datos = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Marca al menos un movimiento.']);
        $total = $this->tesoreria->marcarPagados(array_values(array_map('intval', $datos['ids'])));

        return back()->with('ok', $total === 1 ? '1 movimiento marcado como pagado / cobrado.' : "{$total} movimientos marcados como pagados / cobrados.");
    }

    private function filtro(Request $request): FiltroMovimientos
    {
        $filtro = FiltroMovimientos::desdeArray($request->query());

        if (! $request->has('anio_cofrade_id') && $filtro->desde === null && $filtro->hasta === null) {
            $filtro = $filtro->con(['anioCofradeId' => $this->anios->actual()->id]);
        }

        return $filtro;
    }

    private function formulario(Movimiento $movimiento): View
    {
        return view('tesoreria.movimientos.formulario', ['movimiento' => $movimiento] + $this->selectores->paraTesoreria());
    }
}
