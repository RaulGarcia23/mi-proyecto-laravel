<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AccesoLocalAutomatico;
use App\Http\Requests\PortalDatosRequest;
use App\Models\CuentaPortal;
use App\Models\Hermano;
use App\Models\PrestamoTunica;
use App\Models\ReciboCuota;
use App\Services\ActaService;
use App\Services\AnioCofradeService;
use App\Services\CobroCuotasService;
use App\Services\ComunicadoService;
use App\Services\ContenidoWebService;
use App\Services\EstacionService;
use App\Services\ExportadorService;
use App\Services\HermanoService;
use App\Services\LoteriaService;
use App\Services\PortalService;
use App\Services\ProteccionDatosService;
use App\Services\SelectoresService;
use App\Services\SolicitudBajaService;
use App\Services\SolicitudCertificadoService;
use App\Services\SolicitudTunicaService;
use App\Services\TunicaService;
use App\Services\UsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PortalController extends Controller
{
    public function __construct(private readonly PortalService $portal) {}

    public function inicio(Request $request, ContenidoWebService $contenido, ComunicadoService $comunicados, HermanoService $hermanos, EstacionService $estaciones): View
    {
        $hermano = $this->hermano($request);
        $estacion = $this->portal->estacionActual();

        return view('portal.inicio', [
            'hermano' => $hermano,
            'estacion' => $estacion,
            'papeleta' => $this->portal->papeleta($estacion, $hermano),
            'solicitud' => $this->portal->solicitud($estacion, $hermano),
            'pendientes' => $this->portal->recibos($hermano)->filter(fn (ReciboCuota $r) => $r->cobrable())->values(),
            'actos' => $contenido->proximosActos(4),
            'comunicados' => $comunicados->vigentes()->take(3),
            'antiguedad' => $hermanos->antiguedad($hermano),
            'papeletasSacadas' => $estaciones->historialDe($hermano->id)->count(),
        ]);
    }

    public function avisos(ComunicadoService $comunicados): View
    {
        return view('portal.avisos', ['comunicados' => $comunicados->vigentes()]);
    }

    public function pedirTunica(Request $request, SolicitudTunicaService $tunicas): RedirectResponse
    {
        $datos = $request->validate([
            'talla' => ['nullable', 'string', 'max:20'],
            'altura_cm' => ['nullable', 'integer', 'between:80,230'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ], [], ['altura_cm' => 'altura']);
        $tunicas->solicitar($this->hermano($request), $datos);

        return redirect()->route('portal.papeleta')->with('ok', 'Petición de túnica enviada. Te avisaremos aquí cuando esté preparada.');
    }

    public function cambiarHermano(Request $request): RedirectResponse
    {
        $id = (int) $request->validate(['hermano_id' => ['required', 'integer']])['hermano_id'];
        $cuenta = $request->user('portal');
        abort_unless($cuenta instanceof CuentaPortal && $this->portal->hermanosDe($cuenta->email)->contains('id', $id), 403);
        $request->session()->put(PortalService::SESION_HERMANO, $id);

        return back();
    }

    public function datos(Request $request, SolicitudBajaService $bajas): View
    {
        $hermano = $this->hermano($request);

        return view('portal.datos', ['hermano' => $hermano, 'cuentaPortal' => $this->cuenta($request), 'solicitudBaja' => $bajas->pendienteDe($hermano)]);
    }

    public function descargarDatos(Request $request, HermanoService $hermanos, ProteccionDatosService $proteccion, ExportadorService $exportador): Response
    {
        $hermano = $hermanos->obtenerFicha($this->hermano($request)->id);
        activity('portal')->performedOn($this->cuenta($request))->causedBy($this->cuenta($request))->withProperties(['hermano' => $hermano->numero])->log('Descarga de sus datos personales');

        return $exportador->pdf('pdf.datos-personales', $proteccion->informe($hermano), "mis-datos-{$hermano->numero}");
    }

    public function solicitarBaja(Request $request, SolicitudBajaService $bajas): RedirectResponse
    {
        $datos = $request->validate([
            'motivo' => ['nullable', 'string', 'max:2000'],
            'confirmar' => ['accepted'],
        ], ['confirmar.accepted' => 'Marca la casilla para confirmar que quieres darte de baja.']);

        $bajas->solicitar($this->hermano($request), $datos['motivo'] ?? null);

        return redirect()->route('portal.datos')->with('ok', 'Hemos recibido tu solicitud de baja. Secretaría la tramitará y se pondrá en contacto contigo si hace falta.');
    }

    public function anularBaja(Request $request, SolicitudBajaService $bajas): RedirectResponse
    {
        $bajas->anular($this->hermano($request));

        return redirect()->route('portal.datos')->with('ok', 'Solicitud de baja anulada. ¡Nos alegra que sigas con nosotros!');
    }

    public function guardarDatos(PortalDatosRequest $request): RedirectResponse
    {
        $this->portal->actualizarDatos($this->hermano($request), $request->validated());

        return redirect()->route('portal.datos')->with('ok', 'Tus datos se han actualizado. ¡Gracias!');
    }

    public function guardarEmail(Request $request): RedirectResponse
    {
        $cuenta = $this->cuenta($request);
        $hermano = $this->hermano($request);
        $datos = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', 'confirmed'],
            'password_actual' => $cuenta->password === null ? ['nullable'] : ['required', 'current_password:portal'],
        ], [], ['email' => 'nuevo correo', 'password_actual' => 'contraseña actual']);

        $email = PortalService::normalizarEmail($datos['email']);
        if ($this->portal->cambiarEmail($cuenta, $hermano, $email, $request->ip())) {
            return redirect()->route('portal.datos')->with('ok', "Correo cambiado. A partir de ahora entra con {$email}.");
        }

        $aviso = "La ficha de {$hermano->nombre_completo} ya usa el correo {$email}. Para verla, entra con ese correo.";
        if ($this->portal->hermanosDe($cuenta->email)->isEmpty()) {
            Auth::guard('portal')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('ok', $aviso);
        }

        $request->session()->forget(PortalService::SESION_HERMANO);

        return redirect()->route('portal.inicio')->with('ok', $aviso);
    }

    public function papeleta(Request $request, SelectoresService $selectores, EstacionService $estaciones, TunicaService $tunicas, SolicitudTunicaService $solicitudesTunica): View
    {
        $hermano = $this->hermano($request);
        $estacion = $this->portal->estacionActual();

        return view('portal.papeleta', [
            'hermano' => $hermano,
            'estacion' => $estacion,
            'papeleta' => $this->portal->papeleta($estacion, $hermano),
            'solicitud' => $this->portal->solicitud($estacion, $hermano),
            'sitios' => $this->portal->sitiosSolicitables($estacion),
            'tronos' => $selectores->tronos(),
            'historial' => $estaciones->historialDe($hermano->id),
            'tunica' => $tunicas->deHermano($hermano->id)->first(fn (PrestamoTunica $p) => $p->fecha_devolucion === null),
            'solicitudTunica' => $solicitudesTunica->deEsteAnio($hermano),
            'tallas' => $tunicas->tallas(),
        ]);
    }

    public function solicitar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'sitio_cortejo_id' => ['required', 'integer', 'exists:sitios_cortejo,id'],
            'trono_id' => ['nullable', 'integer', 'exists:tronos,id'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ], [], ['sitio_cortejo_id' => 'sitio en el cortejo', 'trono_id' => 'paso']);

        $this->portal->solicitar($this->portal->estacionActual(), $this->hermano($request), $datos);

        return redirect()->route('portal.papeleta')->with('ok', 'Solicitud enviada. Secretaría la revisará y te asignará tu sitio en el cortejo.');
    }

    public function anular(Request $request): RedirectResponse
    {
        $this->portal->anularSolicitud($this->portal->estacionActual(), $this->hermano($request));

        return redirect()->route('portal.papeleta')->with('ok', 'Solicitud anulada.');
    }

    public function pdf(Request $request, int $id, ExportadorService $exportador): Response
    {
        $papeleta = $this->portal->papeletaPropia($id, $this->hermano($request));

        return $exportador->pdfEnLinea('pdf.papeletas', ['papeletas' => [$papeleta], 'estacion' => $papeleta->estacion], "papeleta-{$papeleta->numero}");
    }

    public function cuotas(Request $request): View
    {
        $hermano = $this->hermano($request);

        return view('portal.cuotas', ['hermano' => $hermano, 'recibos' => $this->portal->recibos($hermano)]);
    }

    public function justificante(Request $request, int $id, CobroCuotasService $cobros, ActaService $actas, AnioCofradeService $anios, ExportadorService $exportador): Response
    {
        $recibo = $cobros->paraJustificante($id, $this->hermano($request));

        return $exportador->pdfEnLinea('pdf.justificante-cuota', [
            'recibo' => $recibo,
            'tesorero' => $actas->tesoreroDeAnio($anios->actual()),
        ], "justificante-cuota-{$recibo->numero}");
    }

    public function contrasena(Request $request): View
    {
        return view('portal.contrasena', ['cuenta' => $this->cuenta($request)]);
    }

    public function loteria(Request $request, LoteriaService $loteria): View
    {
        return view('portal.loteria', ['sorteos' => $loteria->deHermano($this->hermano($request)->id)]);
    }

    public function documentos(Request $request, SolicitudCertificadoService $certificados): View
    {
        return view('portal.documentos', ['solicitudes' => $certificados->deHermano($this->hermano($request))]);
    }

    public function carnet(Request $request, HermanoService $hermanos, AnioCofradeService $anios, ExportadorService $exportador): Response
    {
        $hermano = $hermanos->obtenerFicha($this->hermano($request)->id);

        return $exportador->pdfEnLinea('pdf.carnet-hermano', ['hermano' => $hermano, 'anio' => $anios->actual()], "carnet-hermano-{$hermano->numero}");
    }

    public function pedirCertificado(Request $request, SolicitudCertificadoService $certificados): RedirectResponse
    {
        $motivo = $request->validate(['motivo' => ['nullable', 'string', 'max:255']], [], ['motivo' => 'para qué lo necesitas'])['motivo'] ?? null;
        $certificados->solicitar($this->hermano($request), $motivo);

        return redirect()->route('portal.documentos')->with('ok', 'Petición enviada. Secretaría preparará tu certificado firmado.');
    }

    public function guardarContrasena(Request $request): RedirectResponse
    {
        $cuenta = $this->cuenta($request);
        $datos = $request->validate([
            'password_actual' => $cuenta->password === null ? ['nullable'] : ['required', 'current_password:portal'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['password_actual' => 'contraseña actual', 'password' => 'nueva contraseña']);

        $this->portal->cambiarContrasena($cuenta, $datos['password'], $request->ip());

        return redirect()->route('portal.contrasena')->with('ok', 'Contraseña guardada.');
    }

    public function gestion(Request $request, UsuarioService $usuarios): RedirectResponse
    {
        $hermano = $this->hermano($request);
        $usuario = $usuarios->deHermano($hermano);
        abort_if($usuario === null, 403);

        Auth::guard('web')->login($usuario);
        $request->session()->regenerate();
        activity('accesos')->causedBy($usuario)->withProperties(['ip' => $request->ip(), 'email' => $this->cuenta($request)->email])->log('Acceso a la gestión desde la zona de hermanos');

        return redirect()->route('dashboard')->withoutCookie(AccesoLocalAutomatico::COOKIE_PAUSA);
    }

    private function cuenta(Request $request): CuentaPortal
    {
        $cuenta = $request->user('portal');
        abort_unless($cuenta instanceof CuentaPortal, 403);

        return $cuenta;
    }

    private function hermano(Request $request): Hermano
    {
        $hermano = $request->attributes->get('hermano');
        abort_unless($hermano instanceof Hermano, 403);

        return $hermano;
    }
}
