@extends('layouts.app')

@section('titulo', 'Protección de datos')

@section('contenido')
    @php
        $tarjetas = [
            ['Sin cláusula firmada', $contadores['sin_consentimiento'], 'shield-exclamation', $contadores['sin_consentimiento'] > 0 ? 'warning' : 'success'],
            ['Autorizan fotos', $contadores['con_imagen'], 'camera', 'info'],
            ['Aceptan comunicaciones', $contadores['con_comunicaciones'], 'envelope', 'info'],
            ['Anonimizados', $contadores['anonimizados'], 'incognito', 'secondary'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">{{ $valor }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Cómo se usa</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li class="mb-2"><strong>Consentimiento:</strong> en la ficha de cada hermano (Editar › Protección de datos) se anota cuándo firmó la cláusula y si autoriza fotos y comunicaciones. La solicitud de alta en PDF ya incluye la cláusula.</li>
                        <li class="mb-2"><strong>Derecho de acceso:</strong> si un hermano pide sus datos, desde su ficha pulsa «Sus datos (RGPD)» y entrégale el PDF con todo lo que la hermandad guarda de él.</li>
                        <li><strong>Derecho al olvido y conservación:</strong> los datos de quien está de baja no deben guardarse indefinidamente. Al anonimizar se borran nombre, DNI, contacto, dirección, cuenta bancaria e historial; se conservan el número, el sexo y las fechas de alta y baja para las estadísticas. <strong>No se puede deshacer.</strong></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold"><i class="bi bi-incognito me-1"></i> Bajas que se pueden anonimizar</span>
                    <form method="get" class="d-flex align-items-center gap-2 small">
                        <label for="anios" class="text-nowrap">De baja hace más de</label>
                        <input type="number" min="1" max="50" class="form-control form-control-sm" style="width: 70px" id="anios" name="anios" value="{{ $anios }}" data-autoenviar>
                        <span>años</span>
                    </form>
                </div>
                <div class="table-responsive" style="max-height: 320px">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Nº</th><th>Hermano</th><th>Baja</th></tr></thead>
                        <tbody>
                        @forelse ($anonimizables as $hermano)
                            <tr><td>{{ $hermano->numero }}</td><td><a href="{{ route('hermanos.show', $hermano->id) }}" class="text-body">{{ $hermano->nombre_listado }}</a></td><td>{{ $hermano->fecha_baja?->format('d/m/Y') }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">No hay bajas tan antiguas pendientes de anonimizar.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($anonimizables->isNotEmpty())
                    <div class="card-footer bg-body">
                        <form method="post" action="{{ route('proteccion-datos.anonimizar') }}" class="d-flex flex-wrap align-items-center gap-3" data-confirmar="¿Anonimizar {{ $anonimizables->count() }} hermanos? No se puede deshacer.">
                            @csrf
                            <input type="hidden" name="anios" value="{{ $anios }}">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="confirmar" name="confirmar" value="1">
                                <label class="form-check-label small" for="confirmar">He hecho una copia de seguridad y entiendo que no se puede deshacer</label>
                            </div>
                            <button class="btn btn-danger btn-sm ms-auto"><i class="bi bi-incognito me-1"></i> Anonimizar {{ $anonimizables->count() }}</button>
                        </form>
                        @error('confirmar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
