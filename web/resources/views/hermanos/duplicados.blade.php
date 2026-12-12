@extends('layouts.app')

@section('titulo', 'Hermanos duplicados')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a>
@endsection

@section('contenido')
    <p class="text-muted">Fichas que podrían ser la misma persona. Compara cada pareja y únelas, o márcalas como personas distintas para que no vuelvan a salir.</p>

    @forelse ($parejas as $pareja)
        @php
            [$nivel, $color] = \App\Services\DuplicadoService::NIVELES[$pareja['nivel']];
        @endphp
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <span class="badge text-bg-{{ $color }}">{{ $nivel }}</span>
                <span class="fw-semibold">{{ $pareja['motivo'] }}</span>
                <div class="ms-auto d-flex gap-2">
                    <form method="post" action="{{ route('hermanos.duplicados.descartar') }}">
                        @csrf
                        <input type="hidden" name="a" value="{{ $pareja['a']->id }}">
                        <input type="hidden" name="b" value="{{ $pareja['b']->id }}">
                        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg me-1"></i> Son personas distintas</button>
                    </form>
                    <a href="{{ route('hermanos.duplicados.comparar', ['a' => $pareja['a']->id, 'b' => $pareja['b']->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-intersect me-1"></i> Comparar y unir</a>
                </div>
            </div>
            <div class="row g-0">
                @foreach ([$pareja['a'], $pareja['b']] as $hermano)
                    <div class="col-md-6 p-3 ficha-pareja">
                        <a href="{{ route('hermanos.show', $hermano->id) }}" target="_blank" class="fw-semibold text-body">nº {{ $hermano->numero }} · {{ $hermano->nombre_listado }}</a>
                        @if ($hermano->baja)
                            <span class="badge text-bg-secondary ms-1">Baja</span>
                        @endif
                        <div class="small text-muted mt-1">
                            {{ $hermano->dni ?? 'Sin DNI' }}
                            · {{ $hermano->fecha_nacimiento?->format('d/m/Y') ?? 'sin fecha de nacimiento' }}
                            · alta {{ $hermano->fecha_alta?->format('d/m/Y') ?? $hermano->anioAlta->nombre }}
                        </div>
                        <div class="small text-muted">{{ $hermano->domicilio }}, {{ $hermano->localidad }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success"></i>
                No se han encontrado hermanos duplicados.
            </div>
        </div>
    @endforelse

    @if ($descartes->isNotEmpty())
        <details class="card mt-4">
            <summary class="card-header fw-semibold small">{{ $descartes->count() === 1 ? '1 pareja marcada' : $descartes->count().' parejas marcadas' }} como personas distintas</summary>
            <ul class="list-group list-group-flush">
                @foreach ($descartes as $descarte)
                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2 small">
                        <span>
                            @foreach ([$descarte->hermanoA, $descarte->hermanoB] as $hermano)
                                @if ($hermano)
                                    <a href="{{ route('hermanos.show', $hermano->id) }}" class="text-body">nº {{ $hermano->numero }} · {{ $hermano->nombre_listado }}</a>
                                @else
                                    <span class="text-muted">ficha eliminada</span>
                                @endif
                                @if ($loop->first)<span class="text-muted mx-1">y</span>@endif
                            @endforeach
                        </span>
                        <form method="post" action="{{ route('hermanos.duplicados.recuperar', $descarte->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-arrow-counterclockwise me-1"></i> Volver a revisar</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
@endsection
