@extends('layouts.app')

@section('titulo', $tunica->exists ? 'Editar túnica '.$tunica->codigo : 'Añadir túnicas')
@section('migas')
    <a href="{{ route('tunicas.index') }}">Túnicas</a>
@endsection

@section('acciones')
    @if ($tunica->exists)
        <form method="post" action="{{ route('tunicas.destroy', $tunica->id) }}" data-confirmar="¿Eliminar la túnica {{ $tunica->codigo }}?">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar</button>
        </form>
    @endif
@endsection

@section('contenido')
    <div class="card" style="max-width: 760px">
        <div class="card-body">
            <form method="post" action="{{ $tunica->exists ? route('tunicas.update', $tunica->id) : route('tunicas.store') }}" class="row g-3">
                @csrf
                @if ($tunica->exists)
                    @method('put')
                @endif
                @unless ($tunica->exists)
                    <div class="col-md-4">
                        <label class="form-label" for="cantidad">Cuántas</label>
                        <input type="number" min="1" max="200" class="form-control @error('cantidad') is-invalid @enderror" id="cantidad" name="cantidad" value="{{ old('cantidad', 1) }}">
                        <div class="form-text">Si son varias iguales, se numeran solas.</div>
                    </div>
                @endunless
                <div class="col-md-4">
                    <label class="form-label" for="codigo">Código</label>
                    <input class="form-control font-monospace text-uppercase @error('codigo') is-invalid @enderror" id="codigo" name="codigo" maxlength="20" value="{{ old('codigo', $tunica->codigo) }}">
                    @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="talla">Talla</label>
                    <input class="form-control @error('talla') is-invalid @enderror" id="talla" name="talla" maxlength="20" required list="lista-tallas" value="{{ old('talla', $tunica->talla) }}">
                    <datalist id="lista-tallas">
                        @foreach ($tallas as $talla)
                            <option value="{{ $talla }}">
                        @endforeach
                    </datalist>
                    @error('talla')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tipo">Tipo</label>
                    <input class="form-control" id="tipo" name="tipo" maxlength="60" list="lista-tipos" value="{{ old('tipo', $tunica->tipo) }}" placeholder="Nazareno, monaguillo…">
                    <datalist id="lista-tipos">
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo }}">
                        @endforeach
                    </datalist>
                </div>
                @if ($tunica->exists)
                    <div class="col-md-6">
                        <label class="form-label" for="estado">Estado</label>
                        <select class="form-select" id="estado" name="estado">
                            @foreach (\App\Models\Tunica::ESTADOS as $clave => $texto)
                                <option value="{{ $clave }}" @selected(old('estado', $tunica->estado) === $clave)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="2" maxlength="500">{{ old('observaciones', $tunica->observaciones) }}</textarea>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ $tunica->exists ? route('tunicas.show', $tunica->id) : route('tunicas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
