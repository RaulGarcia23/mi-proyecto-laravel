@extends('layouts.publico')

@section('titulo', 'Titulares')

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Nuestros Titulares</h1>
            <p class="mb-0 opacity-75">Las sagradas imágenes que veneramos en nuestra Hermandad</p>
        </div>
    </header>

    <section class="container py-5">
        @forelse ($titulares as $titular)
            <article id="titular-{{ $titular->id }}" class="row g-4 align-items-center web-titular {{ $loop->last ? '' : 'mb-5 pb-5 border-bottom' }}">
                @if ($titular->imagen)
                    <div @class(['col-md-5', 'order-md-2' => $loop->even])>
                        <img src="{{ route('web.imagen.titular', $titular->id) }}" alt="{{ $titular->nombre }}" class="img-fluid rounded-4 shadow web-imagen-titular" loading="lazy">
                    </div>
                @endif
                <div class="{{ $titular->imagen ? 'col-md-7' : 'col-12' }}">
                    <h2 class="mb-1">{{ $titular->nombre }}</h2>
                    @if ($titular->subtitulo)<p class="lead text-primary mb-3">{{ $titular->subtitulo }}</p>@endif
                    @if ($titular->autor || $titular->fecha_hechura)
                        <p class="small text-muted">
                            @if ($titular->autor)<i class="bi bi-brush me-1"></i>{{ $titular->autor }}@endif
                            @if ($titular->autor && $titular->fecha_hechura) · @endif
                            @if ($titular->fecha_hechura){{ $titular->fecha_hechura }}@endif
                        </p>
                    @endif
                    @if ($titular->descripcion)
                        <div class="web-texto">{!! nl2br(e($titular->descripcion)) !!}</div>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-muted">Muy pronto podrás conocer aquí a nuestros Sagrados Titulares.</p>
        @endforelse
    </section>
@endsection
