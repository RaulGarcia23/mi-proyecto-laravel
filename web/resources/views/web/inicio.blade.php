@extends('layouts.publico')

@section('contenido')
    <header class="web-portada" style="--fondo-web: url('{{ asset('img/fondo-titulares.jpg') }}')">
        <div class="web-portada-rayos" aria-hidden="true"></div>
        <div class="container">
            <div class="web-halo mx-auto">
                <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo de la Hermandad" class="web-escudo-portada" width="112" height="112">
            </div>
            <h1 class="web-portada-titulo">{{ config('resucitado.nombre') }}</h1>
            <p class="web-portada-sub">Resurrexit sicut dixit, alleluia.</p>
            <div class="web-acciones">
                @auth('portal')
                    <a href="{{ route('portal.inicio') }}" class="web-pastilla">Mi zona de hermano</a>
                @else
                    <a href="{{ route('login') }}" class="web-pastilla">Zona de hermanos</a>
                @endauth
                <a href="{{ route('web.hermandad') }}" class="web-enlace">Conoce la Hermandad</a>
            </div>
        </div>
        <p class="web-portada-oficial">{{ config('resucitado.nombre_oficial') }} · {{ config('resucitado.localidad') }}</p>
    </header>

    @if ($textos['web_bienvenida'])
        <section class="web-seccion">
            <div class="container">
                <p class="web-frase">{!! nl2br(e($textos['web_bienvenida'])) !!}</p>
            </div>
        </section>
    @endif

    @if ($salida)
        @include('web.partials.cuenta-atras', ['salida' => $salida])
    @endif

    <section class="web-seccion">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    <div class="web-cabecera-seccion">
                        <h2 class="web-titulo-seccion">Noticias</h2>
                        <a href="{{ route('web.noticias') }}" class="web-enlace">Ver todas</a>
                    </div>
                    <div class="row g-4">
                        @forelse ($noticias as $noticia)
                            <div @class(['col-12' => $loop->first, 'col-md-6' => ! $loop->first])>
                                @include('web.partials.noticia', ['noticia' => $noticia])
                            </div>
                        @empty
                            <div class="col-12"><p class="web-vacio">Pronto publicaremos aquí las noticias de la Hermandad.</p></div>
                        @endforelse
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="web-cabecera-seccion">
                        <h2 class="web-titulo-seccion">Agenda</h2>
                        <a href="{{ route('web.actos') }}" class="web-enlace">Ver todo</a>
                    </div>
                    @if ($actos->isEmpty())
                        <p class="web-vacio">No hay actos programados próximamente.</p>
                    @else
                        <div class="web-lista-actos">
                            @foreach ($actos as $acto)
                                @include('web.partials.acto', ['acto' => $acto])
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="web-seccion web-seccion-gris">
        <div class="container">
            <div class="row g-3 g-lg-4">
                <div class="col-md-6 col-xl-3">
                    <a href="{{ route('web.alta') }}" class="web-tesela">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                        <h2>Hazte hermano</h2>
                        <p>Forma parte de la Hermandad y acompaña a nuestros Titulares.</p>
                        <span class="web-enlace">Solicitar el alta</span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a href="{{ route('portal.papeleta') }}" class="web-tesela">
                        <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
                        <h2>Papeleta de sitio</h2>
                        <p>Pide tu sitio en el cortejo, consulta tus cuotas y mantén al día tus datos.</p>
                        <span class="web-enlace">Pedir mi papeleta</span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a href="{{ route('web.actos') }}" class="web-tesela">
                        <i class="bi bi-calendar-heart" aria-hidden="true"></i>
                        <h2>Cultos y actos</h2>
                        <p>La agenda de cultos, convocatorias y actos de la Hermandad.</p>
                        <span class="web-enlace">Ver la agenda</span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a href="{{ route('web.colabora') }}" class="web-tesela">
                        <i class="bi bi-heart" aria-hidden="true"></i>
                        <h2>Colabora</h2>
                        <p>Ayuda a la Hermandad con un donativo para el culto, el patrimonio y la caridad.</p>
                        <span class="web-enlace">Cómo colaborar</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    @if ($titulares->isNotEmpty())
        <section class="web-seccion web-seccion-negra">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="web-titulo-grande">Nuestros Titulares</h2>
                    <a href="{{ route('web.titulares') }}" class="web-enlace">Conócelos</a>
                </div>
                <div class="row g-4 justify-content-center">
                    @foreach ($titulares as $titular)
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route('web.titulares') }}#titular-{{ $titular->id }}" class="web-titular-tarjeta">
                                @if ($titular->imagen)
                                    <img src="{{ route('web.imagen.titular', $titular->id) }}" alt="{{ $titular->nombre }}" class="web-titular-foto" loading="lazy">
                                @else
                                    <div class="web-sin-imagen h-100"><img src="{{ asset('img/escudo.jpg') }}" alt="" width="72" height="72"></div>
                                @endif
                                <div class="web-titular-pie">
                                    <h3 class="h4 mb-1">{{ $titular->nombre }}</h3>
                                    @if ($titular->subtitulo)<p class="mb-0">{{ $titular->subtitulo }}</p>@endif
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
