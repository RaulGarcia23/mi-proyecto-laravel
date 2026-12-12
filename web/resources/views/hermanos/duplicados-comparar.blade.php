@extends('layouts.app')

@section('titulo', 'Unir fichas duplicadas')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a> / <a href="{{ route('hermanos.duplicados') }}">Duplicados</a>
@endsection

@section('contenido')
    @php
        $fichas = ['a' => [$a, $referencias_a], 'b' => [$b, $referencias_b]];
        $conservar = old('conservar', $a->baja && ! $b->baja ? 'b' : 'a');
    @endphp
    <form method="post" action="{{ route('hermanos.duplicados.unir') }}" data-confirmar="¿Unir las dos fichas? La que no se conserva se elimina y todo su historial pasa a la otra.">
        @csrf
        <input type="hidden" name="a_id" value="{{ $a->id }}">
        <input type="hidden" name="b_id" value="{{ $b->id }}">

        <div class="row g-3 mb-4">
            @foreach ($fichas as $lado => [$hermano, $referencias])
                <div class="col-md-6">
                    <label class="card h-100 tarjeta-eleccion" for="conservar-{{ $lado }}">
                        <div class="card-body">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="conservar" id="conservar-{{ $lado }}" value="{{ $lado }}" @checked($conservar === $lado)>
                                <span class="form-check-label fw-semibold">Conservar esta ficha</span>
                            </div>
                            <div class="fs-5 fw-semibold">nº {{ $hermano->numero }} · {{ $hermano->nombre_completo }}</div>
                            <div class="small text-muted mb-2">
                                @if ($hermano->baja)
                                    <span class="badge text-bg-secondary">De baja {{ $hermano->fecha_baja?->format('d/m/Y') }}</span>
                                @else
                                    <span class="badge text-bg-success">Activo</span>
                                @endif
                                Alta: {{ $hermano->fecha_alta?->format('d/m/Y') ?? $hermano->anioAlta->nombre }}
                            </div>
                            @if ($referencias === [])
                                <div class="small text-muted">Sin recibos, papeletas ni asistencias.</div>
                            @else
                                <ul class="small mb-0 ps-3">
                                    @foreach ($referencias as $nombre => $total)
                                        <li>{{ $nombre }}: {{ $total }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </label>
                </div>
            @endforeach
        </div>

        <div class="card mb-4">
            <div class="card-header fw-semibold"><i class="bi bi-ui-radios me-1"></i> Qué dato se queda en cada caso</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th style="width: 22%">Dato</th><th>Ficha nº {{ $a->numero }}</th><th>Ficha nº {{ $b->numero }}</th></tr></thead>
                    <tbody>
                    @foreach ($campos as $campo)
                        @php
                            $defecto = old('campos.'.$campo['campo'], $campo['a'] !== null ? 'a' : 'b');
                        @endphp
                        <tr @class(['text-muted' => $campo['iguales']])>
                            <td class="small">{{ $campo['etiqueta'] }}</td>
                            @if ($campo['iguales'])
                                <td colspan="2"><i class="bi bi-check2 text-success me-1"></i>{{ $campo['a'] }}</td>
                            @else
                                @foreach (['a', 'b'] as $lado)
                                    <td>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="radio" name="campos[{{ $campo['campo'] }}]" id="c-{{ $campo['campo'] }}-{{ $lado }}" value="{{ $lado }}" @checked($defecto === $lado)>
                                            <label class="form-check-label" for="c-{{ $campo['campo'] }}-{{ $lado }}">{!! $campo[$lado] === null ? '<span class="fst-italic text-muted">vacío</span>' : e($campo[$lado]) !!}</label>
                                        </div>
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <div class="small text-muted flex-grow-1" style="min-width: 260px">
                    Recibos, papeletas, asistencias, cargos, series de lotería y túnicas pasan a la ficha que se conserva. Si las dos tienen recibo del mismo año, se queda el cobrado.
                    La otra ficha se elimina; sus datos quedan en el historial.
                </div>
                <div class="form-check mb-0">
                    <input class="form-check-input @error('confirmar') is-invalid @enderror" type="checkbox" id="confirmar" name="confirmar" value="1">
                    <label class="form-check-label" for="confirmar">Son la misma persona</label>
                </div>
                <button class="btn btn-primary"><i class="bi bi-intersect me-1"></i> Unir fichas</button>
            </div>
            @error('confirmar')<div class="card-footer text-danger small">{{ $message }}</div>@enderror
        </div>
    </form>
@endsection
