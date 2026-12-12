<?php

namespace App\Http\Middleware;

use App\Services\CopiaSeguridadService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CopiaAutomatica
{
    public function __construct(private readonly CopiaSeguridadService $copias) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('resucitado.copias.automaticas') || $request->user() === null || ! Cache::add('copia-automatica-revisada', true, now()->addHours(6))) {
            return;
        }

        try {
            $this->copias->crearSiToca();
        } catch (\Throwable $e) {
            Log::error('No se ha podido crear la copia automática: '.$e->getMessage());
        }
    }
}
