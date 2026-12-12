<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogoRequest;
use App\Services\Catalogos\CatalogoService;
use App\Services\Catalogos\DefinicionCatalogo;
use App\Services\ExportadorService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoService $catalogos) {}

    public function index(Request $request): View
    {
        $visibles = array_filter($this->catalogos->definiciones(), fn (DefinicionCatalogo $d) => (bool) $request->user()?->can($d->permiso));

        return view('catalogos.index', [
            'grupos' => collect($visibles)->groupBy(fn (DefinicionCatalogo $d) => $d->grupo),
        ]);
    }

    public function listar(Request $request, string $catalogo): View
    {
        return view('catalogos.listar', [
            'definicion' => $this->autorizada($request, $catalogo),
            'registros' => $this->catalogos->listar($catalogo),
            'catalogos' => $this->catalogos,
        ]);
    }

    public function exportar(Request $request, string $catalogo, ExportadorService $exportador): Response
    {
        $definicion = $this->autorizada($request, $catalogo);

        return $exportador->xlsx($definicion->titulo, array_column($definicion->campos, 'etiqueta'), $this->catalogos->listar($catalogo)->map(
            fn (Model $registro) => array_map(fn (string $campo) => $this->catalogos->valorMostrado($definicion, $registro, $campo), array_keys($definicion->campos)),
        )->all());
    }

    public function create(Request $request, string $catalogo): View
    {
        return view('catalogos.formulario', [
            'definicion' => $this->autorizada($request, $catalogo),
            'registro' => null,
        ]);
    }

    public function store(CatalogoRequest $request, string $catalogo): RedirectResponse
    {
        $this->catalogos->crear($catalogo, $request->validated());

        return redirect()->route('catalogos.listar', $catalogo)->with('ok', 'Registro creado.');
    }

    public function edit(Request $request, string $catalogo, int $id): View
    {
        return view('catalogos.formulario', [
            'definicion' => $this->autorizada($request, $catalogo),
            'registro' => $this->catalogos->obtener($catalogo, $id),
        ]);
    }

    public function update(CatalogoRequest $request, string $catalogo, int $id): RedirectResponse
    {
        $this->catalogos->actualizar($catalogo, $this->catalogos->obtener($catalogo, $id), $request->validated());

        return redirect()->route('catalogos.listar', $catalogo)->with('ok', 'Registro actualizado.');
    }

    public function destroy(Request $request, string $catalogo, int $id): RedirectResponse
    {
        $this->autorizada($request, $catalogo);
        $this->catalogos->eliminar($catalogo, $this->catalogos->obtener($catalogo, $id));

        return redirect()->route('catalogos.listar', $catalogo)->with('ok', 'Registro eliminado.');
    }

    private function autorizada(Request $request, string $catalogo): DefinicionCatalogo
    {
        $definicion = $this->catalogos->definicion($catalogo);
        abort_unless((bool) $request->user()?->can($definicion->permiso), 403);

        return $definicion;
    }
}
