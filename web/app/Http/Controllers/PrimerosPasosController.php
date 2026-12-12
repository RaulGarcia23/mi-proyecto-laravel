<?php

namespace App\Http\Controllers;

use App\Services\PrimerosPasosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrimerosPasosController extends Controller
{
    public function __construct(private readonly PrimerosPasosService $pasos) {}

    public function omitir(Request $request): RedirectResponse
    {
        $clave = (string) $request->validate(['clave' => ['required', Rule::in([...PrimerosPasosService::CLAVES, 'todos'])]])['clave'];
        $this->pasos->omitir($clave);

        return back()->with('ok', $clave === 'todos'
            ? 'Primeros pasos ocultos. Puedes volver a mostrarlos desde Ajustes.'
            : 'Paso marcado como «no hace falta».');
    }

    public function restaurar(): RedirectResponse
    {
        $this->pasos->restaurar();

        return back()->with('ok', 'Los primeros pasos vuelven a mostrarse en el Inicio.');
    }
}
