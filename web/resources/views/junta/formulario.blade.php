@extends('layouts.app')

@php($editando = $miembro->exists)

@section('titulo', $editando ? 'Editar miembro de la junta' : 'Añadir miembro a la junta')
@section('migas')
    <a href="{{ route('junta.index', ['anio_cofrade_id' => $miembro->anio_cofrade_id]) }}">Junta directiva</a>
@endsection

@section('contenido')
    <div class="card" style="max-width: 720px">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" action="{{ $editando ? route('junta.update', $miembro->id) : route('junta.store') }}">
                @csrf
                @if ($editando)
                    @method('put')
                @endif
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="anio_cofrade_id">Año cofrade</label>
                        <select class="form-select" id="anio_cofrade_id" name="anio_cofrade_id" required>
                            @foreach ($anios as $anio)
                                <option value="{{ $anio->id }}" @selected((int) old('anio_cofrade_id', $miembro->anio_cofrade_id) === $anio->id)>{{ $anio->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="cargo_id">Cargo</label>
                        <select class="form-select @error('cargo_id') is-invalid @enderror" id="cargo_id" name="cargo_id" required>
                            @foreach ($cargos as $cargo)
                                <option value="{{ $cargo->id }}" @selected((int) old('cargo_id', $miembro->cargo_id) === $cargo->id)>{{ $cargo->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 position-relative">
                        <label class="form-label" for="buscar-hermano">Hermano</label>
                        <input type="hidden" id="hermano_id" name="hermano_id" value="{{ old('hermano_id', $miembro->hermano_id) }}">
                        <input type="search" class="form-control" id="buscar-hermano" autocomplete="off"
                               value="{{ $miembro->hermano ? $miembro->hermano->numero.' · '.$miembro->hermano->nombre_listado : '' }}"
                               placeholder="Escribe nombre o número…"
                               data-buscar-hermano="#hermano_id" data-lista="#lista-hermanos" data-url="{{ route('hermanos.buscar') }}">
                        <div id="lista-hermanos" class="list-group position-absolute w-100 shadow-sm" style="z-index: 10"></div>
                        <div class="form-text">Si no es hermano o no lo encuentras, escribe el nombre abajo.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="nombre">Nombre (si no se vincula a un hermano)</label>
                        <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" value="{{ old('nombre', $miembro->hermano_id ? '' : $miembro->nombre) }}" maxlength="255">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="foto">Foto</label>
                        <input type="file" class="form-control @error('foto') is-invalid @enderror" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG o WEBP. Máximo 4 MB.</div>
                        @if ($editando && $miembro->foto)
                            <div class="d-flex align-items-center gap-3 mt-2">
                                <img src="{{ route('junta.foto', $miembro->id) }}" alt="" class="foto-junta">
                                <div class="form-check">
                                    <input type="hidden" name="quitar_foto" value="0">
                                    <input class="form-check-input" type="checkbox" name="quitar_foto" id="quitar_foto" value="1">
                                    <label class="form-check-label" for="quitar_foto">Quitar foto actual</label>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('junta.index', ['anio_cofrade_id' => $miembro->anio_cofrade_id]) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
