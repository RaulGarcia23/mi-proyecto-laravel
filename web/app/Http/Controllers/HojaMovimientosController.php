<?php

namespace App\Http\Controllers;

use App\Services\HojaMovimientosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HojaMovimientosController extends Controller
{
    private const SESION = 'hoja_movimientos';

    public function __construct(private readonly HojaMovimientosService $hoja) {}

    public function index(Request $request): View
    {
        return view('tesoreria.movimientos.excel', ['pendiente' => $request->session()->has(self::SESION)]);
    }

    public function plantilla(): BinaryFileResponse
    {
        return response()
            ->download($this->hoja->plantilla(), 'plantilla-ingresos-gastos.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }

    public function subir(Request $request): RedirectResponse
    {
        $request->validate(
            ['fichero' => ['required', 'file', 'max:5120', 'extensions:xlsx']],
            ['fichero.extensions' => 'El fichero debe ser un Excel (.xlsx).'],
            ['fichero' => 'fichero'],
        );

        $resultado = $this->hoja->analizar((string) $request->file('fichero')?->getRealPath());
        $request->session()->put(self::SESION, ['token' => Str::random(32)] + $resultado);

        return redirect()->route('tesoreria.movimientos.excel.revisar');
    }

    public function revisar(Request $request): View|RedirectResponse
    {
        $resultado = $request->session()->get(self::SESION);
        if (! is_array($resultado)) {
            return redirect()->route('tesoreria.movimientos.excel');
        }

        return view('tesoreria.movimientos.excel-revisar', ['resultado' => $resultado]);
    }

    public function aplicar(Request $request): RedirectResponse
    {
        $resultado = $request->session()->get(self::SESION);
        if (! is_array($resultado) || ! hash_equals((string) $resultado['token'], (string) $request->input('token'))) {
            return redirect()->route('tesoreria.movimientos.excel')->with('error', 'La revisión ha caducado. Vuelve a subir el fichero.');
        }

        $total = $this->hoja->aplicar($resultado['movimientos'], $request->user());
        $request->session()->forget(self::SESION);

        return redirect()->route('tesoreria.movimientos.index')->with('ok', match ($total) {
            0 => 'No había nada que importar.',
            1 => 'Importado 1 movimiento.',
            default => "Importados {$total} movimientos.",
        });
    }

    public function descartar(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESION);

        return redirect()->route('tesoreria.movimientos.excel')->with('ok', 'Importación descartada. No se ha guardado nada.');
    }
}
