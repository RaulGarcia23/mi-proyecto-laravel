@extends('layouts.app')

@section('titulo', $sorteo->exists ? 'Editar sorteo' : 'Nuevo sorteo')
@section('migas')
    <a href="{{ route('loteria.index') }}">Lotería</a>
@endsection

@section('acciones')
    @if ($sorteo->exists)
        <form method="post" action="{{ route('loteria.destroy', $sorteo->id) }}" data-confirmar="¿Eliminar el sorteo y todos sus talonarios?">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar</button>
        </form>
    @endif
@endsection

@section('contenido')
    <div class="card" style="max-width: 760px">
        <div class="card-body">
            <form method="post" action="{{ $sorteo->exists ? route('loteria.update', $sorteo->id) : route('loteria.store') }}" class="row g-3">
                @csrf
                @if ($sorteo->exists)
                    @method('put')
                @endif
                <div class="col-md-8">
                    <label class="form-label" for="nombre">Nombre</label>
                    <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="150" required value="{{ old('nombre', $sorteo->nombre) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="fecha_sorteo">Fecha del sorteo</label>
                    <input type="date" class="form-control" id="fecha_sorteo" name="fecha_sorteo" value="{{ old('fecha_sorteo', $sorteo->fecha_sorteo?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="numeros">Número(s) jugado(s)</label>
                    <input class="form-control font-monospace" id="numeros" name="numeros" maxlength="100" value="{{ old('numeros', $sorteo->numeros) }}" placeholder="12345">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="precio">Precio de la participación (€)</label>
                    <input type="number" step="0.01" min="0.5" class="form-control @error('precio') is-invalid @enderror" id="precio" name="precio" required value="{{ old('precio', $sorteo->precio) }}">
                    @error('precio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="donativo">De ello, donativo (€)</label>
                    <input type="number" step="0.01" min="0" class="form-control @error('donativo') is-invalid @enderror" id="donativo" name="donativo" required value="{{ old('donativo', $sorteo->donativo) }}">
                    <div class="form-text">Lo que gana la hermandad por participación.</div>
                    @error('donativo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="2" maxlength="2000">{{ old('observaciones', $sorteo->observaciones) }}</textarea>
                </div>
                @if ($sorteo->exists)
                    <div class="col-md-4">
                        <label class="form-label" for="talonarios">Número de talonarios</label>
                        <input type="number" min="0" max="1000" class="form-control @error('talonarios') is-invalid @enderror" id="talonarios" name="talonarios" value="{{ old('talonarios', $sorteo->talonarios->count()) }}">
                        @error('talonarios')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8 form-text align-self-center">
                        Si pones menos, se quitan los últimos (los de número más alto), siempre que no estén entregados.
                        Si pones más, se añaden al final con las mismas participaciones que el último.
                        Para quitar talonarios sueltos, márcalos en la lista del sorteo y pulsa «Eliminar marcados».
                    </div>
                @endif
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ $sorteo->exists ? route('loteria.show', $sorteo->id) : route('loteria.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
