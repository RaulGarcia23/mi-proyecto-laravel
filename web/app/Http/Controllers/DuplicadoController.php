<?php

namespace App\Http\Controllers;

use App\Services\DuplicadoService;
use App\Services\HermanoService;
use App\Services\HojaHermanosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DuplicadoController extends Controller
{
    public function __construct(private readonly DuplicadoService $duplicados) {}

    public function index(): View
    {
        return view('hermanos.duplicados', ['parejas' => $this->duplicados->buscar(), 'descartes' => $this->duplicados->descartes()]);
    }

    public function comparar(int $a, int $b): View
    {
        return view('hermanos.duplicados-comparar', $this->duplicados->comparar($a, $b));
    }

    public function unir(Request $request, HermanoService $hermanos): RedirectResponse
    {
        $datos = $request->validate([
            'a_id' => ['required', 'integer', 'different:b_id', 'exists:hermanos,id'],
            'b_id' => ['required', 'integer', 'exists:hermanos,id'],
            'conservar' => ['required', Rule::in(['a', 'b'])],
            'campos' => ['array'],
            'campos.*' => [Rule::in(['a', 'b'])],
            'confirmar' => ['accepted'],
        ], ['confirmar.accepted' => 'Marca la casilla para confirmar.', 'conservar.required' => 'Elige qué ficha se conserva.']);

        $conservar = $datos['conservar'];
        $campos = array_map(
            fn (string $lado) => $lado === $conservar ? 'principal' : 'secundario',
            array_intersect_key($datos['campos'] ?? [], HojaHermanosService::CAMPOS),
        );
        $principal = $hermanos->obtener((int) $datos[$conservar === 'a' ? 'a_id' : 'b_id']);
        $secundario = $hermanos->obtener((int) $datos[$conservar === 'a' ? 'b_id' : 'a_id']);
        $numero = $secundario->numero;
        $movidas = $this->duplicados->unir($principal, $secundario, $campos);

        $detalle = $movidas === [] ? '' : ' Se han pasado: '.implode(', ', array_map(fn ($n, $t) => mb_strtolower($t)." ({$n})", $movidas, array_keys($movidas))).'.';

        return redirect()->route('hermanos.show', $principal->id)->with('ok', "Ficha nº {$numero} unida a esta.{$detalle}");
    }

    public function descartar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'a' => ['required', 'integer'],
            'b' => ['required', 'integer'],
        ]);
        $this->duplicados->descartar((int) $datos['a'], (int) $datos['b']);

        return redirect()->route('hermanos.duplicados')->with('ok', 'Marcados como personas distintas. No volverán a salir.');
    }

    public function recuperar(int $id): RedirectResponse
    {
        $this->duplicados->quitarDescarte($id);

        return redirect()->route('hermanos.duplicados')->with('ok', 'La pareja vuelve a revisarse como posible duplicado.');
    }
}
