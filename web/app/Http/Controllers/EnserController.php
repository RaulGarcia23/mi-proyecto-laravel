<?php

namespace App\Http\Controllers;

use App\DTO\FiltroEnseres;
use App\Http\Requests\EnserRequest;
use App\Models\Enser;
use App\Services\AlmacenamientoService;
use App\Services\EnserService;
use App\Services\ExportadorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnserController extends Controller
{
    public function __construct(private readonly EnserService $enseres) {}

    public function index(Request $request): View
    {
        $filtro = FiltroEnseres::desdeArray($request->query());

        return view('enseres.index', [
            'enseres' => $this->enseres->paginar($filtro),
            'filtro' => $filtro,
            'contadores' => $this->enseres->contadores(),
        ] + $this->enseres->sugerencias());
    }

    public function exportar(Request $request, ExportadorService $exportador): Response
    {
        $filtro = FiltroEnseres::desdeArray($request->query());
        $enseres = $this->enseres->listar($filtro);

        if ($request->query('formato') === 'pdf') {
            return $exportador->pdfEnLinea('pdf.inventario', ['enseres' => $enseres], 'inventario-'.now()->format('Y-m-d'), 'landscape');
        }

        return $exportador->xlsx('inventario '.now()->format('Y-m-d'), ['Código', 'Nombre', 'Categoría', 'Ubicación', 'Estado', 'Cantidad', 'Adquisición', 'Valor unitario', 'Procedencia', 'Prestado a', 'Descripción'], $enseres->map(fn (Enser $e) => [
            $e->codigo, $e->nombre, $e->categoria, $e->ubicacion, $e->estadoNombre(), $e->cantidad, $e->fecha_adquisicion?->format('d/m/Y'),
            $e->valor === null ? null : (float) $e->valor, $e->procedencia, $e->prestamoActivo?->prestado_a, $e->descripcion,
        ])->all());
    }

    public function create(): View
    {
        return view('enseres.formulario', [
            'enser' => new Enser(['codigo' => $this->enseres->siguienteCodigo()]),
        ] + $this->enseres->sugerencias());
    }

    public function store(EnserRequest $request): RedirectResponse
    {
        $enser = $this->enseres->crear($request->safe()->except(['foto', 'quitar_foto']), $request->file('foto'));

        return redirect()->route('enseres.show', $enser->id)->with('ok', "«{$enser->nombre}» añadido al inventario.");
    }

    public function show(int $id): View
    {
        return view('enseres.show', ['enser' => $this->enseres->obtener($id)]);
    }

    public function edit(int $id): View
    {
        return view('enseres.formulario', ['enser' => $this->enseres->obtener($id)] + $this->enseres->sugerencias());
    }

    public function update(EnserRequest $request, int $id): RedirectResponse
    {
        $enser = $this->enseres->actualizar(
            $this->enseres->obtener($id),
            $request->safe()->except(['foto', 'quitar_foto']),
            $request->file('foto'),
            $request->boolean('quitar_foto'),
        );

        return redirect()->route('enseres.show', $enser->id)->with('ok', 'Enser actualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->enseres->eliminar($this->enseres->obtener($id));

        return redirect()->route('enseres.index')->with('ok', 'Enser eliminado del inventario.');
    }

    public function foto(int $id, AlmacenamientoService $almacenamiento): StreamedResponse
    {
        $ruta = $this->enseres->rutaFoto($this->enseres->obtener($id));
        abort_if($ruta === null, 404);

        return $almacenamiento->respuesta($ruta, 'private, max-age=86400');
    }

    public function prestar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'prestado_a' => ['required', 'string', 'max:150'],
            'contacto' => ['nullable', 'string', 'max:150'],
            'fecha_salida' => ['required', 'date'],
            'fecha_prevista' => ['nullable', 'date', 'after_or_equal:fecha_salida'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['prestado_a' => 'prestado a', 'fecha_salida' => 'fecha de salida', 'fecha_prevista' => 'devolución prevista']);

        $prestamo = $this->enseres->prestar($this->enseres->obtener($id), $datos);

        return back()->with('ok', "Préstamo a {$prestamo->prestado_a} registrado.");
    }

    public function devolver(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'fecha_devolucion' => ['required', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['fecha_devolucion' => 'fecha de devolución']);

        $this->enseres->devolver($this->enseres->obtener($id), Carbon::parse($datos['fecha_devolucion']), $datos['observaciones'] ?? null);

        return back()->with('ok', 'Devolución registrada.');
    }

    public function actualizarPrestamo(Request $request, int $prestamoId): RedirectResponse
    {
        $datos = $request->validate([
            'prestado_a' => ['required', 'string', 'max:150'],
            'contacto' => ['nullable', 'string', 'max:150'],
            'fecha_salida' => ['required', 'date'],
            'fecha_prevista' => ['nullable', 'date', 'after_or_equal:fecha_salida'],
            'fecha_devolucion' => ['nullable', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['prestado_a' => 'prestado a', 'fecha_salida' => 'fecha de salida', 'fecha_prevista' => 'devolución prevista', 'fecha_devolucion' => 'fecha de devolución']);

        $this->enseres->corregirPrestamo($this->enseres->prestamo($prestamoId), $datos);

        return back()->with('ok', 'Préstamo corregido.');
    }

    public function eliminarPrestamo(int $prestamoId): RedirectResponse
    {
        $this->enseres->eliminarPrestamo($this->enseres->prestamo($prestamoId));

        return back()->with('ok', 'Préstamo eliminado.');
    }
}
