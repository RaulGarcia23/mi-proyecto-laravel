@extends('layouts.app')

@section('titulo', 'Fichas incompletas')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a> / Hermanos activos con datos sin rellenar
@endsection

@section('contenido')
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('hermanos.incompletas') }}" @class(['btn btn-sm', 'btn-primary' => $falta === null, 'btn-outline-primary' => $falta !== null])>Todas</a>
        @foreach (\App\Services\HermanoService::FALTAS as $clave => $texto)
            <a href="{{ route('hermanos.incompletas', ['falta' => $clave]) }}" @class(['btn btn-sm', 'btn-primary' => $falta === $clave, 'btn-outline-primary' => $falta !== $clave])>{{ $texto }} <span class="badge text-bg-light ms-1">{{ $contadores[$clave] }}</span></a>
        @endforeach
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3">Nº</th><th>Hermano</th><th>Le falta</th><th></th></tr></thead>
                <tbody>
                @forelse ($filas as $fila)
                    <tr>
                        <td class="ps-3 fw-semibold text-primary">{{ $fila['hermano']->numero }}</td>
                        <td><a href="{{ route('hermanos.show', $fila['hermano']->id) }}" class="text-body">{{ $fila['hermano']->nombre_listado }}</a></td>
                        <td>
                            @foreach ($fila['faltas'] as $clave)
                                <span class="badge text-bg-warning fw-normal">{{ \Illuminate\Support\Str::after(\App\Services\HermanoService::FALTAS[$clave], 'Sin ') }}</span>
                            @endforeach
                        </td>
                        <td class="text-end pe-3"><a href="{{ route('hermanos.edit', $fila['hermano']->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil me-1"></i> Completar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-5"><i class="bi bi-check2-circle fs-3 d-block mb-2 text-success"></i>No hay fichas incompletas{{ $falta ? ' de este tipo' : '' }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
