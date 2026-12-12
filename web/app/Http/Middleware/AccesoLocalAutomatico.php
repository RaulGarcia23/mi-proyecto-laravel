<?php

namespace App\Http\Middleware;

use App\Services\UsuarioService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccesoLocalAutomatico
{
    public const COOKIE_PAUSA = 'sin_acceso_automatico';

    private const IPS = ['127.0.0.1', '::1'];

    private const HOSTS = ['127.0.0.1', 'localhost', '[::1]', '::1'];

    public function __construct(private readonly UsuarioService $usuarios) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->permitido($request) && ($usuario = $this->usuarios->paraAccesoLocal()) !== null) {
            Auth::guard('web')->login($usuario);
            $request->session()->regenerate();
            activity('accesos')->causedBy($usuario)->withProperties(['ip' => $request->ip()])->log('Acceso automático desde este ordenador');

            if ($request->routeIs('login')) {
                return redirect()->intended(route('dashboard'));
            }
        }

        return $next($request);
    }

    private function permitido(Request $request): bool
    {
        return config('resucitado.acceso_local.automatico') === true
            && app()->environment('local')
            && Auth::guard('web')->guest()
            && $request->isMethodSafe()
            && in_array($request->server('REMOTE_ADDR'), self::IPS, true)
            && $this->hostLocal(strtolower($request->getHost()))
            && ! $request->headers->has('X-Forwarded-For')
            && ! $request->headers->has('Forwarded')
            && ! $request->cookies->has(self::COOKIE_PAUSA);
    }

    private function hostLocal(string $host): bool
    {
        $extra = array_map(fn (string $h) => strtolower(trim($h)), explode(',', (string) config('resucitado.acceso_local.hosts', '')));

        return in_array($host, [...self::HOSTS, ...array_filter($extra)], true) || str_ends_with($host, '.localhost');
    }
}
