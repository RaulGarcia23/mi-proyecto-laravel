<?php

namespace App\Http\Controllers;

use App\Services\RegistroActividadService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistroActividadController extends Controller
{
    public function __invoke(Request $request, RegistroActividadService $registro): View
    {
        $datos = $request->validate([
            'modulo' => ['nullable', 'string', 'max:50'],
            'usuario' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $filtro = [
            'modulo' => $datos['modulo'] ?? null,
            'usuario' => isset($datos['usuario']) ? (int) $datos['usuario'] : null,
            'desde' => $datos['desde'] ?? null,
            'hasta' => $datos['hasta'] ?? null,
            'texto' => $datos['q'] ?? null,
        ];

        return view('actividad.index', [
            'actividades' => $registro->paginar($filtro),
            'filtro' => $filtro,
            'modulos' => $registro->modulos(),
            'usuarios' => $registro->usuarios(),
        ]);
    }
}
