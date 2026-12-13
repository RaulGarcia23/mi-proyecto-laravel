<?php

namespace App\Http\Controllers;

use App\Services\AnioCofradeService;
use App\Services\CambioAnioService;
use App\Services\SelectoresService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CambioAnioController extends Controller
{
    public function __invoke(Request $request, CambioAnioService $cambio, AnioCofradeService $anios, SelectoresService $selectores): View
    {
        $anio = $anios->obtener($request->integer('anio_cofrade_id') ?: null);

        return view('cambio-anio.index', [
            'anio' => $anio,
            'anios' => $selectores->anios(),
            'tareas' => $cambio->tareas($anio),
        ]);
    }
}
