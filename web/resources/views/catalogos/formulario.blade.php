@extends('layouts.app')

@section('titulo', ($registro ? 'Editar ' : 'Nuevo ').$definicion->singular)
@section('migas')
    <a href="{{ route('catalogos.index') }}">Catálogos</a> / <a href="{{ route('catalogos.listar', $definicion->clave) }}">{{ $definicion->titulo }}</a>
@endsection

@section('contenido')
    <div class="card" style="max-width: 640px">
        <div class="card-body">
            <form method="post" action="{{ $registro ? route('catalogos.update', [$definicion->clave, $registro->id]) : route('catalogos.store', $definicion->clave) }}">
                @csrf
                @if ($registro)
                    @method('put')
                @endif
                @foreach ($definicion->campos as $nombre => $campo)
                    @if ($campo['tipo'] === 'checkbox')
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="{{ $nombre }}" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="{{ $nombre }}" name="{{ $nombre }}" value="1" @checked(old($nombre, $registro?->{$nombre}))>
                            <label class="form-check-label" for="{{ $nombre }}">{{ $campo['etiqueta'] }}</label>
                        </div>
                    @elseif ($campo['tipo'] === 'select')
                        <div class="mb-3">
                            <label class="form-label" for="{{ $nombre }}">{{ $campo['etiqueta'] }}</label>
                            <select class="form-select @error($nombre) is-invalid @enderror" id="{{ $nombre }}" name="{{ $nombre }}">
                                @foreach ($campo['opciones'] ?? [] as $valor => $texto)
                                    <option value="{{ $valor }}" @selected((string) old($nombre, $registro?->{$nombre}) === (string) $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                            @error($nombre)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label" for="{{ $nombre }}">{{ $campo['etiqueta'] }}</label>
                            <input type="{{ $campo['tipo'] }}" @if ($campo['tipo'] === 'number') step="any" @endif class="form-control @error($nombre) is-invalid @enderror" id="{{ $nombre }}" name="{{ $nombre }}" value="{{ old($nombre, $registro?->{$nombre}) }}">
                            @error($nombre)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif
                @endforeach
                <div class="d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('catalogos.listar', $definicion->clave) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
