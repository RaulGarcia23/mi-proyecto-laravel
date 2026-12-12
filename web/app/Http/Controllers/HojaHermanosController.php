<?php

namespace App\Http\Controllers;

use App\DTO\FiltroHermanos;
use App\Services\HojaHermanosService;
use App\Services\SelectoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HojaHermanosController extends Controller
{
    private const SESION = 'hoja_hermanos';

    public function __construct(private readonly HojaHermanosService $hoja) {}

    public function index(Request $request, SelectoresService $selectores): View
    {
        return view('hermanos.excel', [
            'filtro' => FiltroHermanos::desdeArray($request->query()),
            'pendiente' => $request->session()->has(self::SESION),
        ] + $selectores->paraHermano());
    }

    public function descargar(Request $request): BinaryFileResponse
    {
        $datos = $request->validate([
            'campos' => ['required', 'array', 'min:1'],
            'campos.*' => ['string', Rule::in(array_keys(HojaHermanosService::CAMPOS))],
        ], ['campos.required' => 'Elige al menos un dato para descargar.']);

        $ruta = $this->hoja->generar(FiltroHermanos::desdeArray($request->query()), array_values($datos['campos']));

        return response()
            ->download($ruta, 'hermanos-para-editar-'.now()->format('Y-m-d').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }

    public function plantilla(): BinaryFileResponse
    {
        return response()
            ->download($this->hoja->plantillaAltas(), 'plantilla-altas-hermanos.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }

    public function subir(Request $request): RedirectResponse
    {
        $request->validate([
            'fichero' => ['required', 'file', 'max:5120', 'extensions:xlsx'],
            'altas' => ['nullable', 'boolean'],
        ], ['fichero.extensions' => 'El fichero debe ser un Excel (.xlsx).'], ['fichero' => 'fichero']);

        $resultado = $this->hoja->analizar((string) $request->file('fichero')?->getRealPath(), $request->boolean('altas'));
        $request->session()->put(self::SESION, ['token' => Str::random(32)] + $resultado);

        return redirect()->route('hermanos.excel.revisar');
    }

    public function revisar(Request $request): View|RedirectResponse
    {
        $resultado = $request->session()->get(self::SESION);
        if (! is_array($resultado)) {
            return redirect()->route('hermanos.excel');
        }

        return view('hermanos.excel-revisar', ['resultado' => $resultado]);
    }

    public function aplicar(Request $request): RedirectResponse
    {
        $resultado = $request->session()->get(self::SESION);
        if (! is_array($resultado) || ! hash_equals((string) $resultado['token'], (string) $request->input('token'))) {
            return redirect()->route('hermanos.excel')->with('error', 'La revisión ha caducado. Vuelve a subir el fichero.');
        }

        $totales = $this->hoja->aplicar($resultado['hermanos'], $resultado['altas'] ?? []);
        $request->session()->forget(self::SESION);

        $partes = array_filter([
            $totales['actualizados'] > 0 ? ($totales['actualizados'] === 1 ? 'actualizado 1 hermano' : "actualizados {$totales['actualizados']} hermanos") : null,
            $totales['altas'] > 0 ? ($totales['altas'] === 1 ? 'dado de alta 1 hermano nuevo' : "dados de alta {$totales['altas']} hermanos nuevos") : null,
        ]);

        return redirect()->route('hermanos.index')->with('ok', $partes === [] ? 'No había nada que guardar.' : ucfirst(implode(' y ', $partes)).'.');
    }

    public function descartar(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESION);

        return redirect()->route('hermanos.excel')->with('ok', 'Importación descartada. No se ha cambiado nada.');
    }
}
