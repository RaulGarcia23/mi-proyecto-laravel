<?php

namespace App\Services;

use App\Http\Middleware\AccesoLocalAutomatico;
use App\Models\CuentaPortal;
use App\Models\Hermano;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccesoService
{
    public function __construct(
        private readonly PortalService $portal,
        private readonly UsuarioService $usuarios,
    ) {}

    public function entrarComoHermano(Request $request, CuentaPortal $cuenta, string $metodo): ?User
    {
        $request->session()->regenerate();
        $request->session()->forget(PortalService::SESION_HERMANO);
        $this->portal->registrarAcceso($cuenta, $metodo, $request->ip());

        foreach ($this->portal->hermanosDe($cuenta->email) as $hermano) {
            $usuario = $this->usuarios->deHermano($hermano);
            if ($usuario === null) {
                continue;
            }

            Auth::guard('web')->login($usuario);
            $request->session()->put(PortalService::SESION_HERMANO, $hermano->id);
            activity('accesos')->causedBy($usuario)->withProperties(['ip' => $request->ip(), 'email' => $cuenta->email])->log('Acceso a la gestión desde la zona de hermanos');

            return $usuario;
        }

        return null;
    }

    public function entrarComoUsuario(Request $request, User $usuario): void
    {
        $request->session()->regenerate();

        $hermano = $usuario->hermano()->first();
        if (! $hermano instanceof Hermano || $hermano->email === null) {
            return;
        }

        $cuenta = $this->portal->cuentaParaEmail($hermano->email);
        if ($cuenta !== null) {
            Auth::guard('portal')->login($cuenta);
            $request->session()->put(PortalService::SESION_HERMANO, $hermano->id);
        }
    }

    public function destino(Request $request, ?User $usuario): RedirectResponse
    {
        $inicioPortal = route('portal.inicio');
        $intencion = $request->session()->pull('url.intended');
        $valida = is_string($intencion) && ($usuario !== null || str_starts_with($intencion, $inicioPortal));

        if ($usuario === null) {
            return redirect()->to($valida ? $intencion : $inicioPortal);
        }

        return redirect()->to($valida ? $intencion : route('dashboard'))->withoutCookie(AccesoLocalAutomatico::COOKIE_PAUSA);
    }

    public function salir(Request $request): void
    {
        Auth::guard('web')->logout();
        Auth::guard('portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
