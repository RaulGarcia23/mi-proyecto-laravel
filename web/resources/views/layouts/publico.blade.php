<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('descripcion', config('resucitado.nombre_oficial').' · '.config('resucitado.localidad'))">
    <title>@hasSection('titulo') @yield('titulo') · @endif {{ config('resucitado.nombre') }}</title>
    <meta property="og:site_name" content="{{ config('resucitado.nombre') }}">
    <meta property="og:locale" content="es_ES">
    <meta property="og:type" content="@yield('og_tipo', 'website')">
    <meta property="og:title" content="@hasSection('titulo')@yield('titulo')@else{{ config('resucitado.nombre') }}@endif">
    <meta property="og:description" content="@yield('descripcion', config('resucitado.nombre_oficial').' · '.config('resucitado.localidad'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_imagen', asset('img/fondo-titulares.jpg'))">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/jpeg" href="{{ asset('img/escudo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/escudo.jpg') }}">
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
        ['ruta' => 'web.semana-santa', 'patron' => 'web.semana-santa', 'texto' => 'Semana Santa'],
        ['ruta' => 'web.noticias', 'patron' => ['web.noticias', 'web.noticia'], 'texto' => 'Noticias'],
        ['ruta' => 'web.galeria', 'patron' => 'web.galeria', 'texto' => 'Galería'],
    ];
    $textosPie = app(\App\Services\AjusteService::class)->textosWeb();
@endphp
<nav class="navbar navbar-expand-lg web-nav sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('web.inicio') }}">
            <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo" class="web-escudo" width="30" height="30">
            <span>{{ config('resucitado.nombre') }}</span>
        </a>
        <div class="d-flex align-items-center gap-1 order-lg-last ms-auto ms-lg-2">
            <button type="button" class="web-boton-tema" data-alternar-tema aria-label="Cambiar entre modo claro y oscuro" title="Modo claro / oscuro"><i class="bi bi-moon-stars"></i></button>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-web" aria-controls="menu-web" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="menu-web">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                @foreach ($enlacesWeb as $enlace)
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs(...(array) $enlace['patron'])]) href="{{ route($enlace['ruta']) }}">{{ $enlace['texto'] }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="pb-3 pb-lg-0">
                @if (auth('portal')->check())
                    <a href="{{ route('portal.inicio') }}" class="web-pastilla web-pastilla-sm">Mi zona de hermano</a>
                @elseif (auth('web')->check())
                    <a href="{{ route('dashboard') }}" class="web-pastilla web-pastilla-sm">Ir a la gestión</a>
                @else
                    <a href="{{ route('login') }}" class="web-pastilla web-pastilla-sm">Iniciar sesión</a>
                @endif
            </div>
        </div>
    </div>
</nav>

<main>
    @yield('contenido')
</main>

<footer class="web-pie">
    <div class="container">
        <div class="row g-4 py-5">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img src="{{ asset('img/escudo.jpg') }}" alt="" class="web-escudo" width="30" height="30">
                    <span class="web-pie-nombre">{{ config('resucitado.nombre') }}</span>
                </div>
                <p class="mb-1">{{ config('resucitado.nombre_oficial') }}</p>
                <p class="fst-italic mb-0">Resurrexit sicut dixit, alleluia</p>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h2>Contacto</h2>
                <ul>
                    @if ($textosPie['web_sede'])
                        <li>{{ $textosPie['web_sede'] }}</li>
                    @endif
                    @if ($textosPie['web_horario'])
                        <li>{{ $textosPie['web_horario'] }}</li>
                    @endif
                    @if ($textosPie['web_email'])
                        <li><a href="mailto:{{ $textosPie['web_email'] }}">{{ $textosPie['web_email'] }}</a></li>
                    @endif
                    @if ($textosPie['web_telefono'])
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $textosPie['web_telefono']) }}">{{ $textosPie['web_telefono'] }}</a></li>
                    @endif
                    <li>{{ config('resucitado.localidad') }}</li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h2>Hermanos</h2>
                <ul>
                    <li><a href="{{ route('web.alta') }}">Hazte hermano</a></li>
                    <li><a href="{{ route('web.colabora') }}">Colabora</a></li>
                    <li><a href="{{ route('web.actos.ics') }}">Añade los actos a tu calendario</a></li>
                    <li><a href="{{ route('login') }}">Iniciar sesión</a></li>
                    <li><a href="{{ route('portal.enlace') }}">Primer acceso o contraseña olvidada</a></li>
                </ul>
                <div class="d-flex gap-3 fs-6 mt-3">
                    @if ($textosPie['web_instagram'])
                        <a href="{{ $textosPie['web_instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    @endif
                    @if ($textosPie['web_facebook'])
                        <a href="{{ $textosPie['web_facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    @endif
                </div>
            </div>
        </div>
        <div class="web-pie-legal">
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
