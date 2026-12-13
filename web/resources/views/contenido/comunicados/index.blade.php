@extends('layouts.app')

@section('titulo', 'Avisos a hermanos')
@section('migas', 'Web pública · se ven en la zona de hermanos')

@section('acciones')
    <a href="{{ route('contenido.comunicados.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nuevo aviso</a>
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3">Aviso</th><th>Visible</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse ($comunicados as $comunicado)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('contenido.comunicados.edit', $comunicado->id) }}" class="fw-semibold text-body">{{ $comunicado->titulo }}</a>
                            @if ($comunicado->importante)<span class="badge text-bg-danger ms-1">Importante</span>@endif
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($comunicado->texto, 110) }}</div>
                        </td>
                        <td class="small text-nowrap">Desde {{ $comunicado->visible_desde->format('d/m/Y') }}{{ $comunicado->visible_hasta ? ' hasta '.$comunicado->visible_hasta->format('d/m/Y') : '' }}</td>
                        <td>
                            @if ($comunicado->vigente())
                                <span class="badge text-bg-success">Visible</span>
                            @elseif ($comunicado->visible_desde->isFuture())
                                <span class="badge text-bg-info">Programado</span>
                            @else
                                <span class="badge text-bg-secondary">Caducado</span>
                            @endif
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('contenido.comunicados.edit', $comunicado->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="{{ route('contenido.comunicados.destroy', $comunicado->id) }}" class="d-inline" data-confirmar="¿Eliminar este aviso?">
                                @csrf
                                @method('delete')
                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-5"><i class="bi bi-megaphone fs-3 d-block mb-2"></i>Todavía no hay avisos. Los que publiques aparecerán en la zona de hermanos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($comunicados->hasPages())
            <div class="card-footer bg-body">{{ $comunicados->links() }}</div>
        @endif
    </div>
@endsection
