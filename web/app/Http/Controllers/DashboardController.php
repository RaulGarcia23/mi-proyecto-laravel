<?php

namespace App\Http\Controllers;

use App\Services\AgendaService;
use App\Services\AvisoService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, AvisoService $avisos, AgendaService $agenda): View
    {
        $usuario = $request->user();
        $gestiona = $usuario?->canAny(['hermanos.editar', 'listados.ver', 'cuotas.ver', 'tesoreria.ver', 'usuarios.gestionar']) ?? false;

        return view('dashboard', $dashboard->resumen() + [
            'gestiona' => $gestiona,
            'avisos' => $usuario && $gestiona ? $avisos->paraUsuario($usuario) : [],
            'primerosPasos' => $usuario ? $avisos->primerosPasos($usuario) : null,
            'proximos' => $agenda->proximos(30, 5),
        ]);
    }
}
