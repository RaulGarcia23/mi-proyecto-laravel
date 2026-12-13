@extends('layouts.publico')

@section('contenido')
    @php
        $enlacesPortal = [
            ['ruta' => 'portal.inicio', 'icono' => 'house', 'texto' => 'Resumen'],
            ['ruta' => 'portal.avisos', 'icono' => 'megaphone', 'texto' => 'Avisos'],
            ['ruta' => 'portal.datos', 'icono' => 'person-vcard', 'texto' => 'Mis datos'],
            ['ruta' => 'portal.papeleta', 'icono' => 'ticket-perforated', 'texto' => 'Papeleta de sitio'],
            ['ruta' => 'portal.cuotas', 'icono' => 'cash-coin', 'texto' => 'Mis cuotas'],
            ['ruta' => 'portal.loteria', 'icono' => 'ticket', 'texto' => 'Mi lotería'],
            ['ruta' => 'portal.documentos', 'icono' => 'file-earmark-text', 'texto' => 'Carnet y certificados'],
            ['ruta' => 'portal.contrasena', 'icono' => 'key', 'texto' => 'Contraseña'],
        ];
    @endphp
    <header class="web-cabecera web-cabecera-portal">
        <div class="container d-flex flex-wrap align-items-center gap-3">
            <div class="me-auto">
                <div class="small text-secondary">Zona de hermanos</div>
                <h1 class="mb-0">{{ $hermanoPortal->nombre_completo }}</h1>
                <div class="small text-secondary">Hermano nº {{ $hermanoPortal->numero }}</div>
            </div>
            @if ($hermanosPortal->count() > 1)
                <form method="post" action="{{ route('portal.hermano') }}" class="d-flex align-items-center gap-2">
                    @csrf
                    <label for="hermano_id" class="small text-nowrap">Ver como</label>
                    <select class="form-select form-select-sm" id="hermano_id" name="hermano_id" data-autoenviar>
                        @foreach ($hermanosPortal as $h)
                            <option value="{{ $h->id }}" @selected($h->id === $hermanoPortal->id)>{{ $h->nombre_completo }} (nº {{ $h->numero }})</option>
                        @endforeach
                    </select>
                </form>
            @endif
            @if (($accesoGestion ?? false) && auth('web')->check())
                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-primary"><i class="bi bi-speedometer2 me-1"></i> Ir a la gestión</a>
            @elseif ($accesoGestion ?? false)
                <form method="post" action="{{ route('portal.gestion') }}">
                    @csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-speedometer2 me-1"></i> Ir a la gestión</button>
                </form>
            @endif
            <form method="post" action="{{ route('portal.salir') }}">
                @csrf
                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión</button>
            </form>
        </div>
    </header>

    <div class="container py-4">
        <ul class="nav nav-pills web-nav-portal mb-4 flex-nowrap overflow-auto">
            @foreach ($enlacesPortal as $enlace)
                <li class="nav-item">
                    <a @class(['nav-link text-nowrap', 'active' => request()->routeIs($enlace['ruta'])]) href="{{ route($enlace['ruta']) }}"><i class="bi bi-{{ $enlace['icono'] }} me-1"></i>{{ $enlace['texto'] }}</a>
                </li>
            @endforeach
        </ul>

        @include('partials.alertas', ['sinOk' => true])

        @yield('pagina')
    </div>
@endsection
