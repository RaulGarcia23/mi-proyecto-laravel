@extends('layouts.app')

@section('titulo', 'Titulares')
@section('migas', 'Web pública')

@section('acciones')
    <a href="{{ route('web.titulares') }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-globe2 me-1"></i> Ver en la web</a>
    <a href="{{ route('contenido.titulares.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Añadir titular</a>
@endsection

@section('contenido')
    <div class="row g-4">
        @forelse ($titulares as $titular)
            <div class="col-sm-6 col-xl-4">
                <div class="card h-100">
                    @if ($titular->imagen)
                        <img src="{{ route('web.imagen.titular', $titular->id) }}" alt="" class="card-img-top" style="height: 220px; object-fit: cover; object-position: center 20%">
                    @endif
                    <div class="card-body">
                        <div class="small text-muted">Orden {{ $titular->orden }}</div>
                        <h2 class="h5 mb-1">{{ $titular->nombre }}</h2>
                        @if ($titular->subtitulo)<p class="small text-muted mb-0">{{ $titular->subtitulo }}</p>@endif
                    </div>
                    <div class="card-footer bg-body d-flex gap-2">
                        <a href="{{ route('contenido.titulares.edit', $titular->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil me-1"></i> Editar</a>
                        <form method="post" action="{{ route('contenido.titulares.destroy', $titular->id) }}" data-confirmar="¿Quitar «{{ $titular->nombre }}» de la web?">
                            @csrf
                            @method('delete')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-stars fs-3 d-block mb-2"></i>Añade los Sagrados Titulares para que aparezcan en la web.</div></div>
            </div>
        @endforelse
    </div>
@endsection
