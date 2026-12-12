<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Inicio') · {{ config('resucitado.nombre') }}</title>
    @include('partials.cabecera-comun')
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
<div class="app">
    @include('partials.menu')

    <div class="contenido">
        <header class="topbar d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-alternar-menu aria-label="Menú">
                <i class="bi bi-list"></i>
            </button>
            <button type="button" class="boton-buscar" data-bs-toggle="modal" data-bs-target="#modal-busqueda">
                <i class="bi bi-search"></i>
                <span class="d-none d-sm-inline">Buscar hermanos, movimientos, páginas…</span>
                <kbd class="d-none d-md-inline">Ctrl K</kbd>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" data-alternar-estilo data-bs-toggle="tooltip" data-bs-placement="bottom" title="Estilo cristal / clásico" aria-label="Cambiar estilo">
                <i class="bi bi-stars"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-alternar-tema data-bs-toggle="tooltip" data-bs-placement="bottom" title="Modo claro / oscuro" aria-label="Cambiar tema">
                <i class="bi bi-moon-stars"></i>
            </button>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center gap-2 text-body" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar" style="width:34px;height:34px">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span class="d-none d-sm-inline small">{{ auth()->user()->name }}</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><span class="dropdown-item-text small text-muted">{{ \App\Services\UsuarioService::ROLES[auth()->user()->getRoleNames()->first()] ?? 'Sin rol' }}</span></li>
                    <li><a class="dropdown-item" href="{{ route('perfil.editar') }}"><i class="bi bi-key me-2"></i>Cambiar contraseña</a></li>
                    @auth('portal')
                        <li><a class="dropdown-item" href="{{ route('portal.inicio') }}"><i class="bi bi-person-vcard me-2"></i>Mi zona de hermano</a></li>
                    @endauth
                    <li><a class="dropdown-item" href="{{ route('web.inicio') }}" target="_blank"><i class="bi bi-globe2 me-2"></i>Ver la web pública</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="pagina">
            <div class="cabecera-pagina">
                <div>
                    @hasSection('migas')
                        <div class="migas">@yield('migas')</div>
                    @endif
                    <h1>@yield('titulo', 'Inicio')</h1>
                </div>
                <div class="d-flex flex-wrap gap-2 no-imprimir">
                    @yield('acciones')
                </div>
            </div>

            @include('partials.alertas', ['sinOk' => true])

            @yield('contenido')
        </main>
    </div>
</div>

<div class="modal fade" id="modal-busqueda" tabindex="-1" aria-label="Buscador" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-transparent border-0"><i class="bi bi-search"></i></span>
                    <input type="search" class="form-control border-0 shadow-none" placeholder="Escribe un nombre, nº de hermano, DNI, concepto…" autocomplete="off" data-busqueda-global data-url="{{ route('buscar') }}">
                </div>
            </div>
            <div class="modal-body pt-2 px-0 resultados-busqueda" data-resultados-busqueda>
                <p class="text-muted small px-3 mb-0">Escribe al menos 2 caracteres. Usa ↑ ↓ para moverte e Intro para abrir.</p>
            </div>
        </div>
    </div>
</div>

<div class="contenedor-toasts">
    @if (session('ok'))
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
