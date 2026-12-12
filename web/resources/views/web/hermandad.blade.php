@extends('layouts.publico')

@section('titulo', 'La Hermandad')

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">La Hermandad</h1>
            <p class="mb-0 opacity-75">{{ config('resucitado.nombre_oficial') }}</p>
        </div>
    </header>

    <section class="container py-5">
        <div class="row g-5">
            <div class="col-lg-8">
                <h2 class="web-titulo-seccion">Historia</h2>
                @if ($textos['web_historia'])
                    <div class="web-texto">{{ \App\Support\Texto::markdown($textos['web_historia']) }}</div>
                @else
                    <p class="text-muted">Muy pronto contaremos aquí la historia de nuestra Hermandad.</p>
                @endif
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Dónde encontrarnos</h2>
                        <dl class="dato mb-0">
                            @if ($textos['web_sede'])
                                <dt>Sede canónica</dt>
                                <dd>{!! nl2br(e($textos['web_sede'])) !!}</dd>
                            @endif
                            @if ($textos['web_horario'])
                                <dt>Secretaría</dt>
                                <dd>{!! nl2br(e($textos['web_horario'])) !!}</dd>
                            @endif
                            @if ($textos['web_email'])
                                <dt>Correo</dt>
                                <dd><a href="mailto:{{ $textos['web_email'] }}">{{ $textos['web_email'] }}</a></dd>
                            @endif
                            @if ($textos['web_telefono'])
                                <dt>Teléfono</dt>
                                <dd>{{ $textos['web_telefono'] }}</dd>
                            @endif
                            <dt>Localidad</dt>
                            <dd>{{ config('resucitado.localidad') }}</dd>
                        </dl>
                    </div>
                </div>
                <div class="card mt-4 web-llamada">
                    <div class="card-body">
                        <h2 class="h5">¿Quieres hacerte hermano?</h2>
                        <p class="small mb-3">Rellena la solicitud y la secretaría se pondrá en contacto contigo para completar la inscripción.</p>
                        <a href="{{ route('web.alta') }}" class="btn btn-primary btn-sm">Hazte hermano</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
