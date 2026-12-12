@extends('layouts.app')

@section('titulo', 'Memoria anual')

@section('contenido')
    <div class="card" style="max-width: 860px">
        <div class="card-body">
            <p class="text-muted">Un documento en PDF con lo más importante del año cofrade, para leerlo en el cabildo general o archivarlo. Cada apartado se rellena solo con lo que hay en la aplicación.</p>
            <form method="post" action="{{ route('memoria.pdf') }}" target="_blank" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="anio_cofrade_id">Año cofrade</label>
                    <select class="form-select" id="anio_cofrade_id" name="anio_cofrade_id">
                        @foreach ($anios as $opcion)
                            <option value="{{ $opcion->id }}" @selected($opcion->id === $anio->id)>{{ $opcion->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <span class="form-label d-block">Apartados</span>
                    @error('secciones')<div class="text-danger small mb-1">{{ $message }}</div>@enderror
                    <div class="row g-2">
                        @foreach ($secciones as $clave => $titulo)
                            <div class="col-sm-6 col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="secciones[]" value="{{ $clave }}" id="seccion-{{ $clave }}" checked>
                                    <label class="form-check-label" for="seccion-{{ $clave }}">{{ $titulo }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="presentacion">Presentación (opcional)</label>
                    <textarea class="form-control" id="presentacion" name="presentacion" rows="6" maxlength="10000" placeholder="Unas palabras del Hermano Mayor o del Secretario al comienzo de la memoria…">{{ old('presentacion') }}</textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i> Generar memoria</button>
                </div>
            </form>
        </div>
    </div>
@endsection
