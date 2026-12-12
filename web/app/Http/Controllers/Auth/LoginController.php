<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AccesoLocalAutomatico;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AccesoService;
use App\Services\OAuthService;
use App\Services\PortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AccesoService $acceso,
        private readonly PortalService $portal,
    ) {}

    public function mostrar(OAuthService $oauth): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('dashboard');
        }

        if (Auth::guard('portal')->check()) {
            return redirect()->route('portal.inicio');
        }

        return view('auth.login', ['proveedores' => $oauth->disponibles()]);
    }

    public function entrar(LoginRequest $request): RedirectResponse
    {
        $cuenta = $request->autenticar();

        if ($cuenta instanceof User) {
            $this->acceso->entrarComoUsuario($request, $cuenta);

            return redirect()->intended(route('dashboard'))->withoutCookie(AccesoLocalAutomatico::COOKIE_PAUSA);
        }

        if ($this->portal->hermanosDe($cuenta->email)->isEmpty()) {
            Auth::guard('portal')->logout();

            return back()->withInput($request->only('email'))->with('error', 'Este correo ya no está asociado a ningún hermano activo. Ponte en contacto con secretaría.');
        }

        return $this->acceso->destino($request, $this->acceso->entrarComoHermano($request, $cuenta, 'contraseña'));
    }

    public function salir(Request $request): RedirectResponse
    {
        $this->acceso->salir($request);

        return redirect()->route('login')->withCookie(cookie(AccesoLocalAutomatico::COOKIE_PAUSA, '1'));
    }
}
