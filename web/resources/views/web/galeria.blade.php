@extends('layouts.publico')

@section('titulo', 'Galería')
@section('descripcion', 'Fotografías de los cultos, actos y salidas de '.config('resucitado.nombre'))

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Galería</h1>
            <p class="mb-0 opacity-75">Las fotografías de nuestros cultos, actos y salidas procesionales</p>
        </div>
    </header>

    <section class="container py-5">
        @forelse ($anios as $anio => $noticias)
            <h2 class="web-titulo-seccion" id="anio-{{ $anio }}">{{ $anio }}</h2>
            @foreach ($noticias as $noticia)
                <div class="mb-5">
                    <h3 class="h5 mb-3"><a href="{{ route('web.noticia', $noticia->slug) }}" class="text-reset">{{ $noticia->titulo }}</a> <span class="small text-secondary fw-normal">· {{ $noticia->publicada_en?->translatedFormat('j \d\e F') }}</span></h3>
                    <div class="row g-2 web-galeria">
                        @if ($noticia->imagen)
                            <div class="col-6 col-md-4 col-lg-3">
                                <a href="{{ route('web.imagen.noticia', $noticia->id) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('web.imagen.noticia', $noticia->id) }}" alt="{{ $noticia->titulo }}" class="img-fluid rounded-3" loading="lazy">
                                </a>
                            </div>
                        @endif
                        @foreach ($noticia->imagenes as $foto)
                            <div class="col-6 col-md-4 col-lg-3">
                                <a href="{{ route('web.imagen.galeria', [$noticia->id, $foto->id]) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('web.imagen.galeria', [$noticia->id, $foto->id]) }}" alt="Foto {{ $loop->iteration }} de {{ $noticia->titulo }}" class="img-fluid rounded-3" loading="lazy">
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @empty
            <p class="web-vacio">Muy pronto podrás ver aquí las fotografías de la Hermandad.</p>
        @endforelse
    </section>
@endsection
