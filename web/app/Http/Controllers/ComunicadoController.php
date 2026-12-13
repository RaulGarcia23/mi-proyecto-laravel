<?php

namespace App\Http\Controllers;

use App\Models\Comunicado;
use App\Services\ComunicadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComunicadoController extends Controller
{
    public function __construct(private readonly ComunicadoService $comunicados) {}

    public function index(): View
    {
        return view('contenido.comunicados.index', ['comunicados' => $this->comunicados->paginar()]);
    }

    public function create(): View
    {
        return view('contenido.comunicados.formulario', ['comunicado' => new Comunicado(['visible_desde' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->comunicados->crear($this->validar($request), $request->user());

        return redirect()->route('contenido.comunicados.index')->with('ok', 'Aviso publicado en la zona de hermanos.');
    }

    public function edit(int $id): View
    {
        return view('contenido.comunicados.formulario', ['comunicado' => $this->comunicados->obtener($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->comunicados->actualizar($this->comunicados->obtener($id), $this->validar($request));

        return redirect()->route('contenido.comunicados.index')->with('ok', 'Aviso actualizado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->comunicados->eliminar($this->comunicados->obtener($id));

        return redirect()->route('contenido.comunicados.index')->with('ok', 'Aviso eliminado.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'texto' => ['required', 'string', 'max:10000'],
            'importante' => ['nullable', 'boolean'],
            'visible_desde' => ['required', 'date'],
            'visible_hasta' => ['nullable', 'date', 'after_or_equal:visible_desde'],
        ], [], ['visible_desde' => 'visible desde', 'visible_hasta' => 'visible hasta']);
    }
}
