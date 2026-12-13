<?php

namespace App\Http\Controllers;

use App\Models\SolicitudBaja;
use App\Models\SolicitudCertificado;
use App\Services\SelectoresService;
use App\Services\SolicitudAltaService;
use App\Services\SolicitudBajaService;
use App\Services\SolicitudCertificadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SolicitudAltaController extends Controller
{
    public function __construct(private readonly SolicitudAltaService $altas) {}

    public function index(SolicitudBajaService $bajas, SelectoresService $selectores, SolicitudCertificadoService $certificados): View
    {
        return view('hermanos.solicitudes-alta', [
            'pendientes' => $this->altas->pendientes(),
            'tramitadas' => $this->altas->tramitadasRecientes(),
            'bajas' => $bajas->pendientes(),
            'certificados' => $certificados->pendientes(),
            'causasBaja' => $selectores->causasBaja(),
        ]);
    }

    public function cerrarCertificado(int $id, string $estado, SolicitudCertificadoService $certificados): RedirectResponse
    {
        $solicitud = $certificados->cerrar($id, $estado);

        return back()->with('ok', "Certificado de {$solicitud->hermano->nombre_completo}: ".mb_strtolower(SolicitudCertificado::ESTADOS[$estado]).'.');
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
