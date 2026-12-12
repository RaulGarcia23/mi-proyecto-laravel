@extends('layouts.app')

@section('titulo', 'Catálogos')

@section('contenido')
    @foreach ($grupos as $grupo => $definiciones)
        <h2 class="h6 text-uppercase text-muted mt-2 mb-3">{{ $grupo }}</h2>
        <div class="row g-3 mb-4">
            @foreach ($definiciones as $definicion)
                <div class="col-sm-6 col-lg-4">
                    <a href="{{ route('catalogos.listar', $definicion->clave) }}" class="card tarjeta-accion h-100">
                        <div class="card-body">
                            <i class="bi bi-{{ $definicion->icono }} icono"></i>
                            <h3 class="h6 mt-3 mb-0">{{ $definicion->titulo }}</h3>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endforeach
@endsection
