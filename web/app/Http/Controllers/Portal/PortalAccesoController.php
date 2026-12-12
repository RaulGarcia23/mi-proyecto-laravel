<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PortalLoginRequest;
use App\Models\CuentaPortal;
use App\Services\OAuthService;
use App\Services\PortalService;
use App\Services\RegistroHermanoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PortalAccesoController extends Controller
{
    public function __construct(
        private readonly PortalService $portal,
        private readonly OAuthService $oauth,
    ) {}

    public function mostrar(): View
    {
        return view('portal.acceso.login', ['proveedores' => $this->oauth->disponibles()]);
    }

    public function entrar(PortalLoginRequest $request): RedirectResponse
    {
        $cuenta = $request->autenticar();

        if ($this->portal->hermanosDe($cuenta->email)->isEmpty()) {
            Auth::guard('portal')->logout();

            return back()->withInput($request->only('email'))->with('error', 'Este correo ya no está asociado a ningún hermano activo. Ponte en contacto con secretaría.');
        }

        return $this->dentro($request, $cuenta, 'contraseña');
    }

    public function pedirEnlace(): View
    {
        return view('portal.acceso.enlace');
    }

    public function registro(): View
    {
        return view('portal.acceso.registro');
    }

    public function enviarRegistro(Request $request, RegistroHermanoService $registro): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido1' => ['required', 'string', 'max:100'],
            'apellido2' => ['nullable', 'string', 'max:100'],
            'fecha_nacimiento' => ['required', 'date', 'before:today'],
            'dni' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [], ['apellido1' => 'primer apellido', 'apellido2' => 'segundo apellido', 'fecha_nacimiento' => 'fecha de nacimiento', 'dni' => 'DNI', 'email' => 'correo electrónico']);

        $registro->solicitar($datos);

        return redirect()->route('portal.registro')->with('ok', "Te hemos enviado un correo a {$datos['email']}. Ábrelo y pulsa «Confirmar mi correo» para terminar (revisa también la carpeta de spam).");
    }

    public function confirmarRegistro(Request $request, RegistroHermanoService $registro): RedirectResponse
    {
        try {
            $cuenta = $registro->confirmar($request->integer('hermano'), (string) $request->query('email'));
        } catch (ReglaNegocioException $e) {
            return redirect()->route('portal.login')->with('error', $e->getMessage());
        }

        Auth::guard('portal')->login($cuenta);
        $this->dentro($request, $cuenta, 'registro de correo');

        return redirect()->route('portal.contrasena')->with('ok', 'Correo confirmado. Ahora crea tu contraseña; si tu correo es de Gmail o de Outlook/Hotmail también podrás entrar con Google o Microsoft.');
    }

    public function enviarEnlace(Request $request): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'string', 'email', 'max:255']], [], ['email' => 'correo electrónico'])['email'];
        $this->portal->enviarEnlace($email);

        return back()->with('ok', 'Si ese correo pertenece a un hermano, en unos minutos recibirás un enlace para elegir tu contraseña. Revisa también la carpeta de spam.');
    }

    public function formularioContrasena(Request $request, string $token): View
    {
        return view('portal.acceso.contrasena', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function guardarContrasena(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['email' => 'correo electrónico', 'password' => 'contraseña']);

        $cuenta = $this->portal->restablecerContrasena($datos['email'], $datos['token'], $datos['password']);
        if ($cuenta === null || $this->portal->hermanosDe($cuenta->email)->isEmpty()) {
            return back()->withInput($request->only('email'))->with('error', 'El enlace no es válido o ha caducado. Pide uno nuevo.');
        }

        Auth::guard('portal')->login($cuenta);

        return $this->dentro($request, $cuenta, 'enlace por correo', 'Contraseña guardada. ¡Bienvenido a la zona de hermanos!');
    }

    public function redirigir(Request $request, string $proveedor): RedirectResponse
    {
        return redirect()->away($this->oauth->urlAutorizacion($proveedor, $request));
    }

    public function vuelta(Request $request, string $proveedor): RedirectResponse
    {
        try {
            $email = $this->oauth->emailVerificado($proveedor, $request);
        } catch (ReglaNegocioException $e) {
            return redirect()->route('portal.login')->with('error', $e->getMessage());
        }

        $cuenta = $this->portal->cuentaParaEmail($email);
        if ($cuenta === null) {
            return redirect()->route('portal.login')->with('error', "El correo {$email} no tiene ningún hermano asignado. Si eres hermano, regístralo en «¿Eres hermano pero nunca diste tu correo?» o pide en secretaría que lo añadan a tu ficha.");
        }

        Auth::guard('portal')->login($cuenta);

        return $this->dentro($request, $cuenta, OAuthService::PROVEEDORES[$proveedor]);
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::guard('portal')->logout();
        $request->session()->forget(PortalService::SESION_HERMANO);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('web.inicio')->with('ok', 'Has cerrado la sesión de la zona de hermanos.');
    }

    private function dentro(Request $request, CuentaPortal $cuenta, string $metodo, ?string $mensaje = null): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget(PortalService::SESION_HERMANO);
        $this->portal->registrarAcceso($cuenta, $metodo, $request->ip());

        $inicio = route('portal.inicio');
        $intencion = $request->session()->get('url.intended');
        if (is_string($intencion) && str_starts_with($intencion, $inicio)) {
            $request->session()->forget('url.intended');
        } else {
            $intencion = $inicio;
        }

        $respuesta = redirect()->to($intencion);

        return $mensaje === null ? $respuesta : $respuesta->with('ok', $mensaje);
    }
}
