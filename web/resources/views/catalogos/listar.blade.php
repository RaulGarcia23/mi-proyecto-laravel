@extends('layouts.app')

@section('titulo', $definicion->titulo)
@section('migas')
    <a href="{{ route('catalogos.index') }}">Catálogos</a>
@endsection

@section('acciones')
    <a href="{{ route('catalogos.exportar', $definicion->clave) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    <a href="{{ route('catalogos.create', $definicion->clave) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nuevo {{ $definicion->singular }}</a>
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    @foreach ($definicion->campos as $campo)
                        <th @class(['ps-3' => $loop->first])>{{ $campo['etiqueta'] }}</th>
                    @endforeach
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($registros as $registro)
                    <tr>
                        @foreach ($definicion->campos as $nombre => $campo)
                            <td @class(['ps-3' => $loop->first])>
                                @if ($campo['tipo'] === 'checkbox')
                                    @if ($registro->{$nombre})<span class="badge text-bg-success">Sí</span>@endif
                                @else
                                    {{ $catalogos->valorMostrado($definicion, $registro, $nombre) }}
                                @endif
                            </td>
                        @endforeach
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('catalogos.edit', [$definicion->clave, $registro->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="{{ route('catalogos.destroy', [$definicion->clave, $registro->id]) }}" class="d-inline" data-confirmar="¿Eliminar este registro?">
                                @csrf
                                @method('delete')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($definicion->campos) + 1 }}" class="text-center text-muted py-5">Sin registros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
