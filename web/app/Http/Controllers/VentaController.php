<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Services\AnioCofradeService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class VentaController extends Controller
{
    public function __construct(
        private readonly VentaService $ventas,
        private readonly AnioCofradeService $anios,
    ) {}

    public function index(Request $request, SelectoresService $selectores): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $ventas = $this->ventas->deAnio($anio);

        return view('ventas.index', [
            'anio' => $anio,
            'anios' => $selectores->anios(),
            'productos' => $this->ventas->productos(),
            'ventas' => $ventas,
            'resumen' => $this->ventas->resumen($ventas),
            'cuentas' => $selectores->cuentas(),
        ]);
    }

    public function crearProducto(): View
    {
        return view('ventas.producto', ['producto' => null]);
    }

    public function editarProducto(int $id): View
    {
        return view('ventas.producto', ['producto' => $this->ventas->producto($id)]);
    }

    public function guardarProducto(Request $request, ?int $id = null): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'precio' => ['required', 'numeric', 'between:0,99999'],
            'stock' => ['nullable', 'integer', 'between:0,100000'],
            'activo' => ['nullable', 'boolean'],
        ]);
        $datos['activo'] = $request->boolean('activo');
        $producto = $this->ventas->guardarProducto($id === null ? null : $this->ventas->producto($id), $datos);

        return redirect()->route('ventas.index')->with('ok', "Producto «{$producto->nombre}» guardado.");
    }

    public function reponer(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => ['required', 'integer', 'between:-100000,100000']]);
        $producto = $this->ventas->reponer($this->ventas->producto($id), (int) $datos['cantidad']);

        return back()->with('ok', "Stock de «{$producto->nombre}»: {$producto->stock} unidades.");
    }

    public function vender(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'cantidad' => ['required', 'integer', 'between:1,10000'],
            'precio' => ['nullable', 'numeric', 'between:0,99999'],
            'comprador' => ['nullable', 'string', 'max:150'],
            'fecha' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $venta = $this->ventas->vender($this->ventas->producto((int) $datos['producto_id']), $datos);

        return back()->with('ok', "Vendidas {$venta->cantidad} × «{$venta->producto->nombre}».");
    }

    public function anular(int $id): RedirectResponse
    {
        $this->ventas->anular($this->ventas->venta($id));

        return back()->with('ok', 'Venta anulada; las unidades vuelven al stock.');
    }

    public function liquidar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio_cofrade_id' => ['required', 'integer', 'exists:anios_cofrades,id'],
            'cuenta_id' => ['required', 'integer', 'exists:cuentas,id'],
        ]);
        $total = $this->ventas->liquidar($this->anios->obtener((int) $datos['anio_cofrade_id']), (int) $datos['cuenta_id'], $request->user());

        return back()->with('ok', 'Pasados '.number_format($total, 2, ',', '.').' € a tesorería.');
    }

    public function exportar(Request $request, ExportadorService $exportador): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return $exportador->xlsx("ventas {$anio->nombre}", ['Fecha', 'Producto', 'Cantidad', 'Precio', 'Importe', 'Comprador', 'En tesorería'], $this->ventas->deAnio($anio)->sortBy('fecha')->map(fn (Venta $v) => [
            $v->fecha->format('d/m/Y'), $v->producto->nombre, $v->cantidad, (float) $v->precio, (float) $v->importe, $v->comprador, $v->movimiento_id ? 'Sí' : 'No',
        ])->values()->all());
    }
}
