<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('descripcion', config('resucitado.nombre_oficial').' · '.config('resucitado.localidad'))">
    <title>@hasSection('titulo') @yield('titulo') · @endif {{ config('resucitado.nombre') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/escudo.jpg') }}">
    <meta name="theme-color" content="#861117">
    <script>
        document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('tema') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));
    </script>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="web">
@php
    $enlacesWeb = [
        ['ruta' => 'web.inicio', 'patron' => 'web.inicio', 'texto' => 'Inicio'],
        ['ruta' => 'web.hermandad', 'patron' => 'web.hermandad', 'texto' => 'La Hermandad'],
        ['ruta' => 'web.titulares', 'patron' => 'web.titulares', 'texto' => 'Titulares'],
        ['ruta' => 'web.patrimonio', 'patron' => 'web.patrimonio', 'texto' => 'Patrimonio'],
        ['ruta' => 'web.actos', 'patron' => 'web.actos', 'texto' => 'Próximos actos'],
        ['ruta' => 'web.noticias', 'patron' => ['web.noticias', 'web.noticia'], 'texto' => 'Noticias'],
    ];
    $textosPie = app(\App\Services\AjusteService::class)->textosWeb();
@endphp
<nav class="navbar navbar-expand-lg web-nav sticky-top" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('web.inicio') }}">
            <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo" class="web-escudo">
            <span class="lh-sm">{{ config('resucitado.nombre') }}<small class="d-block">{{ config('resucitado.localidad') }}</small></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-web" aria-controls="menu-web" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-web">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                @foreach ($enlacesWeb as $enlace)
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs(...(array) $enlace['patron'])]) href="{{ route($enlace['ruta']) }}">{{ $enlace['texto'] }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="ms-lg-3 d-flex gap-2">
                @auth('portal')
                    <a href="{{ route('portal.inicio') }}" class="btn btn-warning btn-sm px-3"><i class="bi bi-person-circle me-1"></i> Mi zona de hermano</a>
                @else
                    <a href="{{ route('portal.login') }}" class="btn btn-warning btn-sm px-3"><i class="bi bi-box-arrow-in-right me-1"></i> Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main>
    @yield('contenido')
</main>

<footer class="web-pie mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ asset('img/escudo.jpg') }}" alt="" class="web-escudo web-escudo-grande">
                    <div>
                        <div class="fw-semibold">{{ config('resucitado.nombre') }}</div>
                        <div class="small opacity-75 fst-italic">Resurrexit sicut dixit, alleluia</div>
                    </div>
                </div>
                <p class="small opacity-75 mb-0">{{ config('resucitado.nombre_oficial') }}</p>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h2 class="h6 text-uppercase opacity-75">Contacto</h2>
                <ul class="list-unstyled small mb-0">
                    @if ($textosPie['web_sede'])
                        <li class="mb-1"><i class="bi bi-geo-alt me-2"></i>{{ $textosPie['web_sede'] }}</li>
                    @endif
                    @if ($textosPie['web_horario'])
                        <li class="mb-1"><i class="bi bi-clock me-2"></i>{{ $textosPie['web_horario'] }}</li>
                    @endif
                    @if ($textosPie['web_email'])
                        <li class="mb-1"><i class="bi bi-envelope me-2"></i><a href="mailto:{{ $textosPie['web_email'] }}">{{ $textosPie['web_email'] }}</a></li>
                    @endif
                    @if ($textosPie['web_telefono'])
                        <li class="mb-1"><i class="bi bi-telephone me-2"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $textosPie['web_telefono']) }}">{{ $textosPie['web_telefono'] }}</a></li>
                    @endif
                    <li class="mb-1"><i class="bi bi-pin-map me-2"></i>{{ config('resucitado.localidad') }}</li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h2 class="h6 text-uppercase opacity-75">Hermanos</h2>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="{{ route('web.alta') }}">Hazte hermano</a></li>
                    <li class="mb-1"><a href="{{ route('portal.login') }}">Zona de hermanos</a></li>
                    <li class="mb-1"><a href="{{ route('portal.enlace') }}">Primer acceso / he olvidado mi contraseña</a></li>
                    <li class="mb-1"><a href="{{ route('login') }}">Acceso de la junta de gobierno</a></li>
                </ul>
                <div class="d-flex gap-3 fs-5">
                    @if ($textosPie['web_instagram'])
                        <a href="{{ $textosPie['web_instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    @endif
                    @if ($textosPie['web_facebook'])
                        <a href="{{ $textosPie['web_facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    @endif
                </div>
            </div>
        </div>
        <hr class="opacity-25">
        <div class="d-flex flex-wrap justify-content-between gap-2 small opacity-75">
            <span>© {{ now()->year }} {{ config('resucitado.nombre') }}</span>
            <span><a href="{{ route('web.privacidad') }}">Política de privacidad</a> · <a href="{{ route('web.aviso-legal') }}">Aviso legal</a></span>
        </div>
    </div>
</footer>

<div class="contenedor-toasts">
    @if (session('ok') && ! request()->routeIs('portal.enlace', 'portal.registro'))
        <div class="toast align-items-center border-0 shadow" role="status" aria-live="polite" data-toast-auto>
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-check-circle-fill text-success me-2"></i>{{ session('ok') }}</div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
        </div>
    @endif
</div>
</body>
</html>
