@extends('layouts.app')

@section('titulo', 'Lotería')

@section('acciones')
    @can('loteria.editar')
        <a href="{{ route('loteria.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nuevo sorteo</a>
    @endcan
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Sorteo</th><th>Fecha</th><th class="text-center">Talonarios</th><th class="text-end">Participaciones</th><th class="text-end">Liquidado</th><th></th></tr></thead>
                <tbody>
                @forelse ($sorteos as $sorteo)
                    <tr>
                        <td><a href="{{ route('loteria.show', $sorteo->id) }}" class="fw-semibold text-body">{{ $sorteo->nombre }}</a><div class="small text-muted">{{ $sorteo->numeros ? 'Nº '.$sorteo->numeros.' · ' : '' }}@euros($sorteo->precio) la participación</div></td>
                        <td>{{ $sorteo->fecha_sorteo?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-center"><span class="badge text-bg-primary">{{ $sorteo->getAttribute('talonarios_count') }}</span></td>
                        <td class="text-end">{{ (int) $sorteo->getAttribute('talonarios_sum_participaciones') }}</td>
                        <td class="text-end fw-semibold">@euros($sorteo->getAttribute('talonarios_sum_liquidado') ?? 0)</td>
                        <td class="text-end"><a href="{{ route('loteria.show', $sorteo->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-ticket fs-3 d-block mb-2"></i>Todavía no hay sorteos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
