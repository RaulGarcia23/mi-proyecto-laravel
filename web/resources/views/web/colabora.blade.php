@extends('layouts.publico')

@section('titulo', 'Colabora')
@section('descripcion', 'Cómo colaborar con '.config('resucitado.nombre'))

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Colabora con la Hermandad</h1>
            <p class="mb-0 opacity-75">Tu ayuda sostiene el culto a nuestros Titulares, el patrimonio y la caridad</p>
        </div>
    </header>

    <section class="container py-5" style="max-width: 860px">
        @if ($textos['web_colaborar'])
            <div class="web-texto mb-5">{{ \App\Support\Texto::markdown($textos['web_colaborar']) }}</div>
        @endif

        <div class="row g-4">
            @if ($textos['web_bizum'])
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h2 class="h5"><i class="bi bi-phone me-1"></i> Bizum</h2>
                            <p class="fs-4 fw-semibold mb-1">{{ $textos['web_bizum'] }}</p>
                            <p class="small text-secondary mb-0">Indica en el concepto «Donativo» y, si quieres, tu nombre.</p>
                        </div>
                    </div>
                </div>
            @endif
            @if ($textos['web_iban_donativos'])
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h2 class="h5"><i class="bi bi-bank me-1"></i> Transferencia</h2>
                            <p class="fs-5 fw-semibold font-monospace mb-1">{{ \App\Support\Iban::formatear($textos['web_iban_donativos']) }}</p>
                            <p class="small text-secondary mb-0">A nombre de {{ config('resucitado.nombre_oficial') }}.</p>
                        </div>
                    </div>
                </div>
            @endif
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5"><i class="bi bi-person-plus me-1"></i> Hazte hermano</h2>
                        <p class="text-secondary">La mejor forma de colaborar es formar parte de la Hermandad.</p>
                        <a href="{{ route('web.alta') }}" class="web-enlace">Solicitar el alta</a>
                    </div>
                </div>
            </div>
            @if ($textos['web_email'] || $textos['web_telefono'])
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h2 class="h5"><i class="bi bi-gift me-1"></i> Donativos en especie</h2>
                            <p class="text-secondary mb-2">Flores, cera, enseres… Escríbenos o llámanos y te contamos qué se necesita.</p>
                            @if ($textos['web_email'])<div><a href="mailto:{{ $textos['web_email'] }}">{{ $textos['web_email'] }}</a></div>@endif
                            @if ($textos['web_telefono'])<div><a href="tel:{{ preg_replace('/[^0-9+]/', '', $textos['web_telefono']) }}">{{ $textos['web_telefono'] }}</a></div>@endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
