@extends('layouts.publico')

@section('contenido')
    <header class="web-portada" style="--fondo-web: url('{{ asset('img/fondo-titulares.jpg') }}')">
        <div class="container text-center text-white">
            <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo de la Hermandad" class="web-escudo-portada mb-4">
            <h1 class="display-5 fw-semibold mb-2">{{ config('resucitado.nombre') }}</h1>
            <p class="lead mb-1">{{ config('resucitado.nombre_oficial') }}</p>
            <p class="fst-italic opacity-75 mb-4">Resurrexit sicut dixit, alleluia · {{ config('resucitado.localidad') }}</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                @auth('portal')
                    <a href="{{ route('portal.inicio') }}" class="btn btn-warning btn-lg px-4"><i class="bi bi-person-circle me-1"></i> Mi zona de hermano</a>
                @else
                    <a href="{{ route('portal.login') }}" class="btn btn-warning btn-lg px-4"><i class="bi bi-box-arrow-in-right me-1"></i> Iniciar sesión</a>
                @endauth
                <a href="{{ route('web.hermandad') }}" class="btn btn-outline-light btn-lg px-4">Conoce la Hermandad</a>
            </div>
        </div>
    </header>

    @if ($textos['web_bienvenida'])
        <section class="container py-5">
            <div class="web-bienvenida mx-auto text-center">
                <p class="lead mb-0">{!! nl2br(e($textos['web_bienvenida'])) !!}</p>
            </div>
        </section>
    @endif

    <section class="container py-5">
        <div class="row g-5">
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <h2 class="web-titulo-seccion mb-0">Noticias</h2>
                    <a href="{{ route('web.noticias') }}" class="small">Ver todas <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="row g-4">
                    @forelse ($noticias as $noticia)
                        <div @class(['col-12' => $loop->first, 'col-md-6' => ! $loop->first])>
                            @include('web.partials.noticia', ['noticia' => $noticia])
                        </div>
                    @empty
                        <div class="col-12"><p class="text-muted">Pronto publicaremos aquí las noticias de la Hermandad.</p></div>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-4">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <h2 class="web-titulo-seccion mb-0">Próximos actos</h2>
                    <a href="{{ route('web.actos') }}" class="small">Agenda <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card">
                    <div class="card-body d-flex flex-column gap-3">
                        @forelse ($actos as $acto)
                            @include('web.partials.acto', ['acto' => $acto])
                        @empty
                            <p class="text-muted small mb-0">No hay actos programados próximamente.</p>
                        @endforelse
                    </div>
                </div>

                <div class="card mt-4 web-llamada">
                    <div class="card-body">
                        <h2 class="h5"><i class="bi bi-ticket-perforated me-1"></i> Papeleta de sitio</h2>
                        <p class="small mb-3">Los hermanos pueden actualizar sus datos, consultar sus cuotas y solicitar su sitio en el cortejo desde la zona de hermanos.</p>
                        <a href="{{ route('portal.login') }}" class="btn btn-primary btn-sm">Entrar en la zona de hermanos</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($titulares->isNotEmpty())
        <section class="web-banda py-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <h2 class="web-titulo-seccion mb-0">Nuestros Titulares</h2>
                    <a href="{{ route('web.titulares') }}" class="small">Conócelos <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="row g-4 justify-content-center">
                    @foreach ($titulares as $titular)
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route('web.titulares') }}#titular-{{ $titular->id }}" class="card h-100 web-tarjeta text-body">
                                @if ($titular->imagen)
                                    <img src="{{ route('web.imagen.titular', $titular->id) }}" alt="{{ $titular->nombre }}" class="card-img-top web-tarjeta-imagen web-imagen-titular" loading="lazy">
                                @endif
                                <div class="card-body text-center">
                                    <h3 class="h5 mb-1">{{ $titular->nombre }}</h3>
                                    @if ($titular->subtitulo)<p class="small text-muted mb-0">{{ $titular->subtitulo }}</p>@endif
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
