@extends('layouts.publico')

@section('titulo', $noticia->titulo)
@section('descripcion', $noticia->entradilla(155))
@section('og_tipo', 'article')
@if ($noticia->imagen)
    @section('og_imagen', route('web.imagen.noticia', $noticia->id))
@endif

@section('contenido')
    <article class="container py-5" style="max-width: 860px">
        <a href="{{ route('web.noticias') }}" class="small"><i class="bi bi-arrow-left"></i> Todas las noticias</a>
        <h1 class="mt-3 mb-2">{{ $noticia->titulo }}</h1>
        <p class="text-muted small mb-4">{{ $noticia->publicada_en?->translatedFormat('l j \d\e F \d\e Y') }}</p>
        @if ($noticia->imagen)
            <img src="{{ route('web.imagen.noticia', $noticia->id) }}" alt="" class="img-fluid rounded-4 shadow-sm mb-4 w-100">
        @endif
        @if ($noticia->resumen)
            <p class="lead">{{ $noticia->resumen }}</p>
        @endif
        <div class="web-texto">{{ $noticia->cuerpoHtml() }}</div>
        @if ($noticia->imagenes->isNotEmpty())
            <div class="row g-2 mt-4 web-galeria">
                @foreach ($noticia->imagenes as $foto)
                    <div class="col-6 col-md-4">
                        <a href="{{ route('web.imagen.galeria', [$noticia->id, $foto->id]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('web.imagen.galeria', [$noticia->id, $foto->id]) }}" alt="Foto {{ $loop->iteration }} de {{ $noticia->titulo }}" class="img-fluid rounded-3" loading="lazy">
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
@endsection
