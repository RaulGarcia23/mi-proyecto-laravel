<?php

namespace App\Http\Controllers;

use App\Models\SolicitudBaja;
use App\Services\SolicitudAltaService;
use App\Services\SolicitudBajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SolicitudAltaController extends Controller
{
    public function __construct(private readonly SolicitudAltaService $altas) {}

    public function index(SolicitudBajaService $bajas): View
    {
        return view('hermanos.solicitudes-alta', [
            'pendientes' => $this->altas->pendientes(),
            'tramitadas' => $this->altas->tramitadasRecientes(),
            'bajas' => $bajas->pendientes(),
        ]);
    }

    public function cerrarBaja(int $id, string $estado, SolicitudBajaService $bajas): RedirectResponse
    {
        $solicitud = $bajas->cerrar($id, $estado);

        return back()->with('ok', "Solicitud de baja de {$solicitud->hermano->nombre_completo} marcada como ".mb_strtolower(SolicitudBaja::ESTADOS[$estado]).'.');
    }

    public function descartar(int $id): RedirectResponse
    {
        $solicitud = $this->altas->descartar($id);

        return back()->with('ok', "Solicitud de {$solicitud->nombreCompleto()} descartada.");
    }

    public function recuperar(int $id): RedirectResponse
    {
        $solicitud = $this->altas->recuperar($id);

        return back()->with('ok', "La solicitud de {$solicitud->nombreCompleto()} vuelve a estar pendiente.");
    }
}
