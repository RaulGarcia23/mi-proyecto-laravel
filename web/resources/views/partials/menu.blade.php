@php
    $activo = fn (array $enlace) => request()->routeIs(...(array) $enlace['patron']) && ! ($enlace['patron'] === 'hermanos.*' && request()->routeIs('hermanos.create', 'hermanos.solicitudes-alta*'));
@endphp
<nav class="sidebar">
    <a href="{{ route('dashboard') }}" class="marca">
        <img src="{{ asset('img/escudo.jpg') }}" alt="Escudo" class="escudo-marco">
        <span>
            <span class="titulo d-block">{{ config('resucitado.nombre') }}</span>
            <small>Gestión de hermanos</small>
        </span>
    </a>
    <div class="menu-scroll" data-menu-grupos>
        @foreach (\App\Support\Menu::grupos(auth()->user()) as $grupo)
            @php
                $abierto = $loop->first || collect($grupo['enlaces'])->contains($activo);
            @endphp
            <div @class(['grupo-menu', 'abierto' => $abierto]) data-grupo="{{ $grupo['clave'] }}" @if ($abierto && ! $loop->first) data-actual @endif>
                <button type="button" class="seccion" aria-expanded="{{ $abierto ? 'true' : 'false' }}" aria-controls="grupo-{{ $grupo['clave'] }}">
                    <span>{{ $grupo['seccion'] }}</span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="grupo-enlaces" id="grupo-{{ $grupo['clave'] }}">
                    <div class="nav flex-column">
                        @foreach ($grupo['enlaces'] as $enlace)
                            <a href="{{ route($enlace['ruta']) }}" @class(['nav-link', 'active' => $activo($enlace)]) @if ($activo($enlace)) aria-current="page" @endif>
                                <i class="bi bi-{{ $enlace['icono'] }}"></i> <span>{{ $enlace['texto'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</nav>
