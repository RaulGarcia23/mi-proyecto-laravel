@extends('layouts.app')

@section('titulo', 'Papeleta nº '.$papeleta->numero)
@section('migas')
    <a href="{{ route('papeletas.index', ['anio_cofrade_id' => $papeleta->estacion->anio_cofrade_id]) }}">Papeletas de sitio</a> / {{ $papeleta->hermano->nombre_completo }}
@endsection

@section('contenido')
    <div class="card" style="max-width: 640px">
        <div class="card-body">
            <form method="post" action="{{ route('papeletas.update', $papeleta->id) }}" class="row g-3">
                @csrf
                @method('put')
                <div class="col-md-3">
                    <label class="form-label" for="numero">Nº papeleta</label>
                    <input type="number" min="1" max="99999" class="form-control @error('numero') is-invalid @enderror" id="numero" name="numero" required value="{{ old('numero', $papeleta->numero) }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="sitio_cortejo_id">Sitio</label>
                    <select class="form-select" id="sitio_cortejo_id" name="sitio_cortejo_id">
                        @foreach ($sitios as $sitio)
                            <option value="{{ $sitio->id }}" @selected((int) old('sitio_cortejo_id', $papeleta->sitio_cortejo_id) === $sitio->id)>{{ $sitio->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="trono_id">Paso</label>
                    <select class="form-select" id="trono_id" name="trono_id">
                        <option value="">—</option>
                        @foreach ($tronos as $trono)
                            <option value="{{ $trono->id }}" @selected((int) old('trono_id', $papeleta->trono_id) === $trono->id)>{{ $trono->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="tramo">Tramo</label>
                    <input type="number" min="1" max="99" class="form-control" id="tramo" name="tramo" value="{{ old('tramo', $papeleta->tramo) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="orden">Puesto</label>
                    <input type="number" min="1" max="999" class="form-control" id="orden" name="orden" value="{{ old('orden', $papeleta->orden) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="importe">Importe (€)</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="importe" name="importe" value="{{ old('importe', $papeleta->importe) }}">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="pagada" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="pagada" name="pagada" value="1" @checked(old('pagada', $papeleta->pagada))>
                        <label class="form-check-label" for="pagada">Pagada</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <input class="form-control" id="observaciones" name="observaciones" maxlength="255" value="{{ old('observaciones', $papeleta->observaciones) }}">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('papeletas.index', ['anio_cofrade_id' => $papeleta->estacion->anio_cofrade_id]) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
