@extends('layouts.app')

@section('titulo', 'Junta directiva')
@section('migas', 'Año cofrade '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}{{ $a->actual ? ' (actual)' : '' }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('junta.pdf', ['anio_cofrade_id' => $anio->id]) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('junta.pdf', ['anio_cofrade_id' => $anio->id, 'formato' => 'fotos']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-person-badge me-1"></i> PDF con fotos</a>
    <a href="{{ route('junta.pdf', ['anio_cofrade_id' => $anio->id, 'formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @can('catalogos.editar')
        <a href="{{ route('catalogos.listar', 'cargos') }}" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Crear, renombrar u ordenar los cargos"><i class="bi bi-list-ol me-1"></i> Cargos</a>
    @endcan
    @can('junta.editar')
        @if ($anterior)
            <form method="post" action="{{ route('junta.copiar') }}" data-confirmar="¿Copiar en {{ $anio->nombre }} los cargos de {{ $anterior->nombre }}? Solo se rellenan los que estén vacíos.">
                @csrf
                <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                <button class="btn btn-outline-primary"><i class="bi bi-files me-1"></i> Copiar de {{ $anterior->nombre }}</button>
            </form>
        @endif
    @endcan
@endsection

@section('contenido')
    @if ($composicion === [])
        <div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-award fs-2 d-block mb-2"></i>No hay cargos definidos. Créalos en Catálogos › Cargos.</div></div>
    @else
        <p class="text-muted small mb-3">Aparecen todos los cargos del catálogo. Pulsa <i class="bi bi-pencil"></i> para cambiar quién ocupa un cargo o <strong>Asignar</strong> en los que estén vacantes.</p>
        <div class="row g-3">
            @foreach ($composicion as $fila)
                @php
                    $miembro = $fila['miembro'];
                    $vacante = $miembro === null || $miembro->nombre_mostrado === '';
                @endphp
                <div class="col-lg-6 col-xxl-4">
                    <div @class(['card h-100', 'cargo-vacante' => $vacante])>
                        <div class="card-body d-flex align-items-center gap-3">
                            @if ($vacante)
                                <span class="avatar avatar-vacante" style="width:64px;height:64px;font-size:1.4rem"><i class="bi bi-person-dash"></i></span>
                            @elseif ($miembro->foto)
                                <img src="{{ route('junta.foto', $miembro->id) }}" alt="" class="foto-junta">
                            @else
                                <span class="avatar" style="width:64px;height:64px;font-size:1.4rem">{{ $miembro->iniciales }}</span>
                            @endif
                            <div class="flex-grow-1 min-w-0">
                                <div class="small text-uppercase text-primary fw-semibold">{{ $fila['cargo']->nombre }}</div>
                                @if ($vacante)
                                    <div class="text-muted fst-italic">Vacante</div>
                                @else
                                    <div class="fw-semibold">
                                        @if ($miembro->hermano && auth()->user()?->can('hermanos.ver'))
                                            <a href="{{ route('hermanos.show', $miembro->hermano->id) }}" class="text-body">{{ $miembro->nombre_mostrado }}</a>
                                        @else
                                            {{ $miembro->nombre_mostrado }}
                                        @endif
                                    </div>
                                    @if ($miembro->hermano)
                                        <div class="small text-muted">Hermano nº {{ $miembro->hermano->numero }} · {{ $miembro->hermano->telefono }}</div>
                                    @else
                                        <div class="small text-warning"><i class="bi bi-exclamation-circle"></i> Sin vincular a un hermano</div>
                                    @endif
                                @endif
                            </div>
                            @can('junta.editar')
                                <div class="d-flex flex-column gap-1">
                                    @if ($miembro === null)
                                        <a href="{{ route('junta.create', ['anio_cofrade_id' => $anio->id, 'cargo_id' => $fila['cargo']->id]) }}" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg me-1"></i>Asignar</a>
                                    @elseif ($vacante)
                                        <a href="{{ route('junta.edit', $miembro->id) }}" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg me-1"></i>Asignar</a>
                                    @else
                                        <a href="{{ route('junta.edit', $miembro->id) }}" class="btn btn-sm btn-outline-secondary" title="Cambiar quién ocupa el cargo"><i class="bi bi-pencil"></i></a>
                                        <form method="post" action="{{ route('junta.destroy', $miembro->id) }}" data-confirmar="¿Dejar vacante el cargo de {{ $fila['cargo']->nombre }}?">
                                            @csrf
                                            @method('delete')
                                            <button class="btn btn-sm btn-outline-danger" title="Dejar vacante"><i class="bi bi-person-x"></i></button>
                                        </form>
                                    @endif
                                </div>
                            @endcan
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
