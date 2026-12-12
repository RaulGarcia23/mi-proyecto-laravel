<?php

use App\Exceptions\ReglaNegocioException;
use App\Http\Middleware\AccesoLocalAutomatico;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\CopiaAutomatica;
use App\Http\Middleware\HermanoPortal;
use App\Http\Middleware\InvalidarAvisos;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [AccesoLocalAutomatico::class, CabecerasSeguridad::class, CopiaAutomatica::class, InvalidarAvisos::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, AccesoLocalAutomatico::class);
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'portal.hermano' => HermanoPortal::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->routeIs('portal.*') ? route('portal.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->routeIs('portal.*') ? route('portal.inicio') : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (ReglaNegocioException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
