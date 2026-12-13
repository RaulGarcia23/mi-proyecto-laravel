<?php

namespace App\Http\Controllers;

use App\Services\ArqueoService;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ArqueoController extends Controller
{
    public function __construct(private readonly ArqueoService $arqueos) {}

    public function index(): View
    {
        return view('tesoreria.arqueo', [
            'cuentas' => $this->arqueos->cuentasConSaldo(),
            'arqueos' => $this->arqueos->recientes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'cuenta_id' => ['required', 'integer', 'exists:cuentas,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'contado' => ['required', 'numeric', 'between:-9999999,9999999'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['cuenta_id' => 'cuenta', 'contado' => 'dinero contado']);

        $arqueo = $this->arqueos->registrar((int) $datos['cuenta_id'], Carbon::parse($datos['fecha']), (float) $datos['contado'], $datos['observaciones'] ?? null, $request->user());
        $diferencia = $arqueo->diferencia();

        return back()->with('ok', match (true) {
            $diferencia === 0.0 => 'Arqueo guardado: la caja cuadra.',
            $diferencia > 0 => 'Arqueo guardado: sobran '.Moneda::formatear($diferencia).'.',
            default => 'Arqueo guardado: faltan '.Moneda::formatear(abs($diferencia)).'.',
        });
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->arqueos->eliminar($id);

        return back()->with('ok', 'Arqueo eliminado.');
    }
}
