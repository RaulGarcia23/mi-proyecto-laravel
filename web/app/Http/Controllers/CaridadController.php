<?php

namespace App\Http\Controllers;

use App\Models\Ayuda;
use App\Services\AnioCofradeService;
use App\Services\CaridadService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CaridadController extends Controller
{
    public function __construct(
        private readonly CaridadService $caridad,
        private readonly AnioCofradeService $anios,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        [$tipo, $texto] = $this->filtros($request);
        $ayudas = $this->caridad->deAnio($anio, $tipo, $texto);

        return view('caridad.index', [
            'anio' => $anio,
            'anios' => $this->selectores->anios(),
            'ayudas' => $ayudas,
            'resumen' => $this->caridad->resumen($this->caridad->deAnio($anio)),
            'tipo' => $tipo,
            'texto' => $texto,
        ]);
    }

    public function create(): View
    {
        return view('caridad.formulario', [
            'ayuda' => new Ayuda(['fecha' => now(), 'tipo' => 'economica']),
            'entidades' => $this->caridad->entidades(),
            'cuentas' => $this->selectores->cuentas(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $cuentaId = $request->boolean('registrar_gasto') ? (int) $request->validate(['cuenta_id' => ['required', 'integer', 'exists:cuentas,id']])['cuenta_id'] : null;
        $ayuda = $this->caridad->crear($datos, $cuentaId, $request->user());

        return redirect()->route('caridad.index', ['anio_cofrade_id' => $ayuda->anio_cofrade_id])->with('ok', 'Ayuda registrada'.($ayuda->movimiento_id ? ' y apuntada como gasto en tesorería.' : '.'));
    }

    public function edit(int $id): View
    {
        return view('caridad.formulario', [
            'ayuda' => $this->caridad->obtener($id),
            'entidades' => $this->caridad->entidades(),
            'cuentas' => $this->selectores->cuentas(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $ayuda = $this->caridad->actualizar($this->caridad->obtener($id), $this->validar($request));

        return redirect()->route('caridad.index', ['anio_cofrade_id' => $ayuda->anio_cofrade_id])->with('ok', 'Ayuda actualizada.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $ayuda = $this->caridad->obtener($id);
        $this->caridad->eliminar($ayuda);

        return redirect()->route('caridad.index', ['anio_cofrade_id' => $ayuda->anio_cofrade_id])
            ->with('ok', 'Ayuda eliminada.'.($ayuda->movimiento_id ? ' El gasto de tesorería se mantiene; bórralo allí si hace falta.' : ''));
    }

    public function memoria(Request $request, ExportadorService $exportador): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        $ayudas = $this->caridad->deAnio($anio)->sortBy('fecha')->values();

        if ($request->query('formato') === 'xlsx') {
            [$tipo, $texto] = $this->filtros($request);

            return $exportador->xlsx("caridad {$anio->nombre}", ['Fecha', 'Tipo', 'Destinatario', 'Entidad', 'Importe', 'Descripción'], $this->caridad->deAnio($anio, $tipo, $texto)->sortBy('fecha')->map(fn (Ayuda $a) => [
                $a->fecha->format('d/m/Y'), $a->tipoNombre(), $a->destinatario, $a->entidad, $a->importe === null ? null : (float) $a->importe, $a->descripcion,
            ])->values()->all());
        }

        return $exportador->pdfEnLinea('pdf.memoria-caridad', [
            'anio' => $anio,
            'ayudas' => $ayudas,
            'resumen' => $this->caridad->resumen($ayudas),
            'detalle' => $request->boolean('detalle'),
        ], "memoria caridad {$anio->nombre}");
    }

    /** @return array{0: string|null, 1: string|null} */
    private function filtros(Request $request): array
    {
        $tipo = $request->query('tipo');
        $texto = $request->query('q');

        return [
            is_string($tipo) && array_key_exists($tipo, Ayuda::TIPOS) ? $tipo : null,
            is_string($texto) && trim($texto) !== '' ? trim($texto) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'tipo' => ['required', Rule::in(array_keys(Ayuda::TIPOS))],
            'destinatario' => ['required', 'string', 'max:150'],
            'entidad' => ['nullable', 'string', 'max:150'],
            'importe' => ['nullable', 'numeric', 'between:0,999999'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
