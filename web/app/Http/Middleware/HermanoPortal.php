<?php

namespace App\Http\Middleware;

use App\Models\CuentaPortal;
use App\Services\PortalService;
use App\Services\UsuarioService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Spatie\Activitylog\Support\CauserResolver;
use Symfony\Component\HttpFoundation\Response;

class HermanoPortal
{
    public function __construct(
        private readonly PortalService $portal,
        private readonly UsuarioService $usuarios,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $cuenta = Auth::guard('portal')->user();
        if (! $cuenta instanceof CuentaPortal) {
            return redirect()->route('portal.login');
        }

        $hermanos = $this->portal->hermanosDe($cuenta->email);
        if ($hermanos->isEmpty()) {
            Auth::guard('portal')->logout();
            $request->session()->forget(PortalService::SESION_HERMANO);

            return redirect()->route('portal.login')->with('error', 'Tu correo ya no está asociado a ningún hermano activo. Ponte en contacto con secretaría.');
        }

        $elegido = (int) $request->session()->get(PortalService::SESION_HERMANO);
        $hermano = $hermanos->firstWhere('id', $elegido) ?? $hermanos->first();
        $request->session()->put(PortalService::SESION_HERMANO, $hermano->id);
        $request->attributes->set('hermano', $hermano);
        View::share(['hermanoPortal' => $hermano, 'hermanosPortal' => $hermanos, 'accesoGestion' => $this->usuarios->deHermano($hermano) !== null]);

        return app(CauserResolver::class)->withCauser($cuenta, fn () => $next($request));
    }
}
