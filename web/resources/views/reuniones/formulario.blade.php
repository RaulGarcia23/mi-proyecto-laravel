@extends('layouts.app')

@php($editando = $reunion->exists)

@section('titulo', $editando ? 'Editar reunión' : 'Nueva reunión')
@section('migas')
    <a href="{{ route('reuniones.index') }}">Reuniones</a>
@endsection

@section('contenido')
    <div class="card" style="max-width: 860px">
        <div class="card-body">
            <form method="post" action="{{ $editando ? route('reuniones.update', $reunion->id) : route('reuniones.store') }}" data-plantillas-reunion="{{ json_encode(['orden' => \App\Models\Reunion::ORDEN_DEL_DIA, 'titulos' => \App\Models\Reunion::TIPOS]) }}">
                @csrf
                @if ($editando)
                    @method('put')
                @endif
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label" for="tipo">Tipo de reunión</label>
                        <select class="form-select @error('tipo') is-invalid @enderror" id="tipo" name="tipo" required>
                            @foreach (\App\Models\Reunion::TIPOS as $clave => $nombre)
                                <option value="{{ $clave }}" @selected(old('tipo', $reunion->tipo) === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="titulo">Título</label>
                        <input class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" value="{{ old('titulo', $reunion->titulo) }}" required maxlength="150">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="fecha">Fecha</label>
                        <input type="date" class="form-control @error('fecha') is-invalid @enderror" id="fecha" name="fecha" value="{{ old('fecha', $reunion->fecha?->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="hora_primera">1ª convocatoria</label>
                        <input type="time" class="form-control @error('hora_primera') is-invalid @enderror" id="hora_primera" name="hora_primera" value="{{ old('hora_primera', $reunion->hora('hora_primera')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="hora_segunda">2ª convocatoria</label>
                        <input type="time" class="form-control @error('hora_segunda') is-invalid @enderror" id="hora_segunda" name="hora_segunda" value="{{ old('hora_segunda', $reunion->hora('hora_segunda')) }}">
                        @error('hora_segunda')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="lugar">Lugar</label>
                        <input class="form-control" id="lugar" name="lugar" value="{{ old('lugar', $reunion->lugar) }}" maxlength="150" placeholder="Ej.: Salón parroquial">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="anio_cofrade_id">Año cofrade</label>
                        <select class="form-select" id="anio_cofrade_id" name="anio_cofrade_id">
                            <option value="">Automático según fecha</option>
                            @foreach ($anios as $anio)
                                <option value="{{ $anio->id }}" @selected((int) old('anio_cofrade_id', $reunion->anio_cofrade_id) === $anio->id)>{{ $anio->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="preside">Preside</label>
                        <input class="form-control" id="preside" name="preside" maxlength="150" list="miembros-junta" value="{{ old('preside', $reunion->preside) }}" placeholder="El presidente/a de la junta">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="secretario">Secretario/a</label>
                        <input class="form-control" id="secretario" name="secretario" maxlength="150" list="miembros-junta" value="{{ old('secretario', $reunion->secretario) }}" placeholder="El secretario/a de la junta">
                    </div>
                    <div class="col-12 form-text mt-1">Firman la convocatoria y el acta. Déjalos vacíos para usar los de la junta directiva del año.</div>
                    @include('reuniones._datalist-junta')
                        <textarea class="form-control @error('orden_del_dia') is-invalid @enderror" id="orden_del_dia" name="orden_del_dia" rows="7" maxlength="10000">{{ old('orden_del_dia', $ordenDelDia) }}</textarea>
                        <div class="form-text">Un punto por línea. Se numeran solos en la convocatoria y en el acta.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="observaciones">Observaciones internas</label>
                        <textarea class="form-control" id="observaciones" name="observaciones" rows="3" maxlength="5000">{{ old('observaciones', $reunion->observaciones) }}</textarea>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ $editando ? route('reuniones.show', $reunion->id) : route('reuniones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
