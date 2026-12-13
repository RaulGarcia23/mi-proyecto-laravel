<?php

namespace App\Http\Controllers;

use App\Models\Donativo;
use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\DonativoService;
use App\Services\ExportadorService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DonativoController extends Controller
{
    public function __construct(
        private readonly DonativoService $donativos,
        private readonly AnioCofradeService $anios,
        private readonly SelectoresService $selectores,
    ) {}

    public function index(Request $request): View
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        [$tipo, $texto] = $this->filtros($request);

        return view('donativos.index', [
            'anio' => $anio,
            'anios' => $this->selectores->anios(),
            'donativos' => $this->donativos->deAnio($anio, $tipo, $texto),
            'resumen' => $this->donativos->resumen($this->donativos->deAnio($anio)),
            'tipo' => $tipo,
            'texto' => $texto,
        ]);
    }

    public function create(): View
    {
        return view('donativos.formulario', [
            'donativo' => new Donativo(['fecha' => now(), 'tipo' => 'dinero']),
            'destinos' => $this->donativos->destinos(),
            'cuentas' => $this->selectores->cuentas(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $cuentaId = $request->boolean('registrar_ingreso') ? (int) $request->validate(['cuenta_id' => ['required', 'integer', 'exists:cuentas,id']])['cuenta_id'] : null;
        $donativo = $this->donativos->crear($datos, $cuentaId, $request->user());

        return redirect()->route('donativos.index', ['anio_cofrade_id' => $donativo->anio_cofrade_id])
            ->with('ok', 'Donativo registrado'.($donativo->movimiento_id ? ' y apuntado como ingreso en tesorería.' : '.'));
    }

    public function edit(int $id): View
    {
        return view('donativos.formulario', [
            'donativo' => $this->donativos->obtener($id),
            'destinos' => $this->donativos->destinos(),
            'cuentas' => $this->selectores->cuentas(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $donativo = $this->donativos->actualizar($this->donativos->obtener($id), $this->validar($request));

        return redirect()->route('donativos.index', ['anio_cofrade_id' => $donativo->anio_cofrade_id])->with('ok', 'Donativo actualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $donativo = $this->donativos->obtener($id);
        $this->donativos->eliminar($donativo);

        return redirect()->route('donativos.index', ['anio_cofrade_id' => $donativo->anio_cofrade_id])
            ->with('ok', 'Donativo eliminado.'.($donativo->movimiento_id ? ' El ingreso de tesorería se mantiene; bórralo allí si hace falta.' : ''));
    }

    public function agradecimiento(int $id, ExportadorService $exportador, ActaService $actas): Response
    {
        $donativo = $this->donativos->marcarAgradecido($this->donativos->obtener($id));

        return $exportador->pdfEnLinea('pdf.agradecimiento', [
            'donativo' => $donativo,
            'firmantes' => $actas->firmantesDeAnio($this->anios->actual()),
        ], 'agradecimiento-donativo-'.$donativo->id);
    }

    public function exportar(Request $request, ExportadorService $exportador): Response
    {
        $anio = $this->anios->obtener($request->integer('anio_cofrade_id') ?: null);
        [$tipo, $texto] = $this->filtros($request);

        return $exportador->xlsx("donativos {$anio->nombre}", ['Fecha', 'Donante', 'Nº hermano', 'Anónimo', 'Tipo', 'Concepto', 'Destino', 'Importe / valor', 'Agradecido', 'En tesorería'], $this->donativos->deAnio($anio, $tipo, $texto)->sortBy('fecha')->map(fn (Donativo $d) => [
            $d->fecha->format('d/m/Y'), $d->nombreDonante(), $d->hermano?->numero, $d->anonimo ? 'Sí' : 'No', Donativo::TIPOS[$d->tipo] ?? $d->tipo, $d->concepto, $d->destino,
            $d->importe === null ? null : (float) $d->importe, $d->agradecido_en?->format('d/m/Y'), $d->movimiento_id ? 'Sí' : 'No',
        ])->values()->all());
    }

    /** @return array{0: string|null, 1: string|null} */
    private function filtros(Request $request): array
    {
        $tipo = $request->query('tipo');
        $texto = $request->query('q');

        return [
            is_string($tipo) && array_key_exists($tipo, Donativo::TIPOS) ? $tipo : null,
            is_string($texto) && trim($texto) !== '' ? trim($texto) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'numero_hermano' => ['nullable', 'integer', 'min:1'],
            'donante' => ['nullable', 'string', 'max:150'],
            'tipo' => ['required', Rule::in(array_keys(Donativo::TIPOS))],
            'concepto' => ['required', 'string', 'max:200'],
            'destino' => ['nullable', 'string', 'max:150'],
            'importe' => ['nullable', 'numeric', 'between:0,9999999'],
            'anonimo' => ['nullable', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ], [], ['numero_hermano' => 'nº de hermano', 'importe' => 'importe o valor']);
    }
}
