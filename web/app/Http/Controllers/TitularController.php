<?php

namespace App\Http\Controllers;

use App\Http\Requests\TitularRequest;
use App\Models\Titular;
use App\Services\ContenidoWebService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TitularController extends Controller
{
    public function __construct(private readonly ContenidoWebService $contenido) {}

    public function index(): View
    {
        return view('contenido.titulares.index', ['titulares' => $this->contenido->titulares()]);
    }

    public function create(): View
    {
        return view('contenido.titulares.formulario', ['titular' => new Titular(['orden' => $this->contenido->titulares()->count() + 1])]);
    }

    public function store(TitularRequest $request): RedirectResponse
    {
        $titular = $this->contenido->crearTitular($request->safe()->except(['imagen', 'quitar_imagen']), $request->file('imagen'));

        return redirect()->route('contenido.titulares.index')->with('ok', "«{$titular->nombre}» añadido a los titulares.");
    }

    public function edit(int $id): View
    {
        return view('contenido.titulares.formulario', ['titular' => $this->contenido->titular($id)]);
    }

    public function update(TitularRequest $request, int $id): RedirectResponse
    {
        $titular = $this->contenido->actualizarTitular(
            $this->contenido->titular($id),
            $request->safe()->except(['imagen', 'quitar_imagen']),
            $request->file('imagen'),
            $request->boolean('quitar_imagen'),
        );

        return redirect()->route('contenido.titulares.index')->with('ok', "«{$titular->nombre}» actualizado.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->contenido->eliminarTitular($this->contenido->titular($id));

        return redirect()->route('contenido.titulares.index')->with('ok', 'Titular eliminado.');
    }
}
