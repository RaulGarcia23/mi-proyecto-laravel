<?php

namespace App\Http\Controllers;

use App\Services\AjusteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AjusteController extends Controller
{
    public function __construct(private readonly AjusteService $ajustes) {}

    public function index(): View
    {
        return view('ajustes.index', [
            'valores' => $this->ajustes->valores(),
            'idAcreedor' => $this->ajustes->idAcreedorSepa(),
            'nombreAcreedor' => $this->ajustes->nombreAcreedorSepa(),
            'pasosOmitidos' => count($this->ajustes->primerosPasosOmitidos()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['cif' => strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $request->input('cif')))]);

        $datos = $request->validate([
            'nombre_oficial' => ['required', 'string', 'max:200'],
            'localidad' => ['required', 'string', 'max:100'],
            'cif' => ['nullable', 'regex:/^[A-Z]\d{7}[0-9A-J]$/'],
            'sepa_sufijo' => ['nullable', 'regex:/^[A-Za-z0-9]{3}$/'],
            'sepa_acreedor_nombre' => ['nullable', 'string', 'max:70'],
        ], [
            'cif.regex' => 'El CIF debe tener una letra, siete números y un dígito o letra de control (p. ej. G23123456).',
            'sepa_sufijo.regex' => 'El sufijo son 3 caracteres; si el banco no te ha dado otro, usa 000.',
        ], [
            'nombre_oficial' => 'nombre oficial',
            'cif' => 'CIF',
            'sepa_sufijo' => 'sufijo',
            'sepa_acreedor_nombre' => 'nombre del acreedor',
        ]);

        $this->ajustes->guardar($datos);

        return redirect()->route('ajustes.index')->with('ok', 'Ajustes guardados.');
    }
}
