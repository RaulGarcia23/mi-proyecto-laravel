@extends('layouts.app')

@section('titulo', 'Etiquetas postales')
@section('migas')
    <a href="{{ route('listados.index') }}">Listados</a> / Etiquetas
@endsection

@section('contenido')
    <form method="get" action="{{ route('etiquetas.pdf') }}" target="_blank">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-funnel me-1"></i> ¿A quién?</div>
                    <div class="card-body">
                        @include('hermanos._filtros', ['campos' => ['q', 'estado', 'sexo', 'edad', 'costalero', 'trono', 'anio', 'orden']])
                        <div class="form-text">Para imprimir la etiqueta de una sola persona, escribe su nombre o su nº en «Buscar».</div>
                        <hr>
                        <label class="form-label">Tipo de etiqueta</label>
                        @foreach ($modos as $valor => $texto)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="modo" id="modo-{{ $valor }}" value="{{ $valor }}" @checked($loop->first)>
                                <label class="form-check-label" for="modo-{{ $valor }}">{{ $texto }}</label>
                            </div>
                        @endforeach
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="con_numero" id="con_numero" value="1">
                            <label class="form-check-label" for="con_numero">Incluir número de hermano</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-grid-3x3 me-1"></i> Formato de hoja (A4)</div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="columnas">Columnas</label>
                                <input type="number" class="form-control" id="columnas" name="columnas" min="1" max="4" value="{{ $config['columnas'] }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="filas">Filas</label>
                                <input type="number" class="form-control" id="filas" name="filas" min="1" max="12" value="{{ $config['filas'] }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="saltar">Saltar etiquetas ya usadas</label>
                            <input type="number" class="form-control" id="saltar" name="saltar" min="0" max="47" value="0">
                            <div class="form-text">Para aprovechar hojas empezadas.</div>
                        </div>
                        <button class="btn btn-primary w-100"><i class="bi bi-file-earmark-pdf me-1"></i> Generar PDF</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
