<?php

namespace App\Http\Middleware;

use App\Services\AvisoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InvalidarAvisos
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if (! $request->isMethodSafe() && $respuesta->getStatusCode() < 500) {
            AvisoService::invalidar();
        }

        return $respuesta;
    }
}
