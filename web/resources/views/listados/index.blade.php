@extends('layouts.app')

@section('titulo', 'Listados')

@section('contenido')
    <div class="row g-3">
        @foreach ($tipos as $clave => $tipo)
            <div class="col-sm-6 col-lg-4 col-xxl-3">
                <a href="{{ route('listados.mostrar', $clave) }}" class="card tarjeta-accion h-100">
                    <div class="card-body">
                        <i class="bi bi-{{ $tipo['icono'] }} icono"></i>
                        <h2 class="h6 mt-3 mb-1">{{ $tipo['titulo'] }}</h2>
                        <p class="text-muted small mb-0">{{ $tipo['descripcion'] }}</p>
                    </div>
                </a>
            </div>
        @endforeach
        <div class="col-sm-6 col-lg-4 col-xxl-3">
            <a href="{{ route('etiquetas.index') }}" class="card tarjeta-accion h-100">
                <div class="card-body">
                    <i class="bi bi-tags icono"></i>
                    <h2 class="h6 mt-3 mb-1">Etiquetas</h2>
                    <p class="text-muted small mb-0">Etiquetas postales en PDF (por hermano o por domicilio).</p>
                </div>
            </a>
        </div>
    </div>
@endsection
