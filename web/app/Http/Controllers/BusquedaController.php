<?php

namespace App\Http\Controllers;

use App\Services\BusquedaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusquedaController extends Controller
{
    public function __invoke(Request $request, BusquedaService $busqueda): JsonResponse
    {
        $texto = $request->query('q');

        return response()->json($busqueda->buscar(is_string($texto) ? mb_substr($texto, 0, 100) : '', $request->user()));
    }
}
