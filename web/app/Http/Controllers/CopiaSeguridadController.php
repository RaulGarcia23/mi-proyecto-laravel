<?php

namespace App\Http\Controllers;

use App\Services\CopiaSeguridadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CopiaSeguridadController extends Controller
{
    public function index(CopiaSeguridadService $copias): View
    {
        return view('copias.index', [
            'ultimas' => $copias->historial(),
            'automaticas' => $copias->automaticas(),
        ]);
    }

    public function crearAutomatica(CopiaSeguridadService $copias): RedirectResponse
    {
        $nombre = $copias->crearAutomatica();

        return redirect()->route('copias.index')->with('ok', "Copia {$nombre} guardada en el servidor.");
    }

    public function descargarAutomatica(Request $request, string $nombre, CopiaSeguridadService $copias): BinaryFileResponse
    {
        $ruta = $copias->rutaAutomatica($nombre);
        abort_if($ruta === null, 404);
        $copias->registrarDescarga($request->user(), (bool) config('resucitado.copias.contrasena'));

        return response()->download($ruta, $nombre, ['Content-Type' => 'application/zip']);
    }

    public function eliminarAutomatica(string $nombre, CopiaSeguridadService $copias): RedirectResponse
    {
        $copias->eliminarAutomatica($nombre);

        return redirect()->route('copias.index')->with('ok', 'Copia eliminada.');
    }

    public function descargar(Request $request, CopiaSeguridadService $copias): BinaryFileResponse
    {
        $datos = $request->validate([
            'contrasena' => ['nullable', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [], ['contrasena' => 'contraseña']);

        $cifrada = ! empty($datos['contrasena']);
        $ruta = $copias->generar($datos['contrasena'] ?? null);
        $copias->registrarDescarga($request->user(), $cifrada);

        return response()
            ->download($ruta, 'copia-resucitado-'.now()->format('Y-m-d-His').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }
}
