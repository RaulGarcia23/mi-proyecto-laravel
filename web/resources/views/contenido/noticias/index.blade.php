@extends('layouts.app')

@section('titulo', 'Noticias')
@section('migas', 'Web pública')

@section('acciones')
    <a href="{{ route('web.noticias') }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-globe2 me-1"></i> Ver en la web</a>
    <a href="{{ route('contenido.noticias.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nueva noticia</a>
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Título</th><th>Publicación</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse ($noticias as $noticia)
                    <tr>
                        <td>
                            <a href="{{ route('contenido.noticias.edit', $noticia->id) }}" class="text-body fw-semibold">{{ $noticia->titulo }}</a>
                            @if ($noticia->destacada)<span class="badge text-bg-warning ms-1">Destacada</span>@endif
                            <div class="small text-muted text-truncate" style="max-width: 520px">{{ $noticia->entradilla(120) }}</div>
                        </td>
                        <td class="small text-nowrap">{{ $noticia->publicada_en?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>
                            @if ($noticia->visible())
                                <span class="badge text-bg-success">Publicada</span>
                            @elseif ($noticia->publicada)
                                <span class="badge text-bg-info">Programada</span>
                            @else
                                <span class="badge text-bg-secondary">Borrador</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($noticia->visible())
                                <a href="{{ route('web.noticia', $noticia->slug) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Ver en la web"><i class="bi bi-box-arrow-up-right"></i></a>
                            @endif
                            <a href="{{ route('contenido.noticias.edit', $noticia->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="{{ route('contenido.noticias.destroy', $noticia->id) }}" class="d-inline" data-confirmar="¿Eliminar la noticia «{{ $noticia->titulo }}»?">
                                @csrf
                                @method('delete')
                                <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-5"><i class="bi bi-newspaper fs-3 d-block mb-2"></i>Todavía no hay noticias. Las que publiques aparecerán en la portada de la web.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $noticias->links() }}</div>
@endsection
