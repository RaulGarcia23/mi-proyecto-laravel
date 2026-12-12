@extends('layouts.app')

@section('titulo', $donativo->exists ? 'Editar donativo' : 'Nuevo donativo')
@section('migas')
    <a href="{{ route('donativos.index') }}">Bienhechores</a>
@endsection

@section('acciones')
    @if ($donativo->exists)
        <form method="post" action="{{ route('donativos.destroy', $donativo->id) }}" data-confirmar="¿Eliminar este donativo?">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar</button>
        </form>
    @endif
@endsection

@section('contenido')
    <div class="card" style="max-width: 860px">
        <div class="card-body">
            <form method="post" action="{{ $donativo->exists ? route('donativos.update', $donativo->id) : route('donativos.store') }}" class="row g-3">
                @csrf
                @if ($donativo->exists)
                    @method('put')
                @endif
                <div class="col-md-4">
                    <label class="form-label" for="fecha">Fecha</label>
                    <input type="date" class="form-control @error('fecha') is-invalid @enderror" id="fecha" name="fecha" required max="{{ now()->toDateString() }}" value="{{ old('fecha', $donativo->fecha?->format('Y-m-d')) }}">
                    @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <span class="form-label d-block">Tipo</span>
                    <div class="btn-group" role="group" aria-label="Tipo de donativo">
                        @foreach (\App\Models\Donativo::TIPOS as $clave => $nombre)
                            <input type="radio" class="btn-check" name="tipo" id="tipo-{{ $clave }}" value="{{ $clave }}" @checked(old('tipo', $donativo->tipo) === $clave)>
                            <label class="btn btn-outline-primary" for="tipo-{{ $clave }}">{{ $nombre }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="numero_hermano">Nº de hermano</label>
                    <input type="number" min="1" class="form-control" id="numero_hermano" name="numero_hermano" value="{{ old('numero_hermano', $donativo->hermano?->numero) }}" placeholder="Si es hermano">
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="donante">O nombre del donante</label>
                    <input class="form-control" id="donante" name="donante" maxlength="150" value="{{ old('donante', $donativo->donante) }}" placeholder="Persona, familia, empresa o hermandad">
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="concepto">Qué ha donado</label>
                    <input class="form-control @error('concepto') is-invalid @enderror" id="concepto" name="concepto" maxlength="200" required value="{{ old('concepto', $donativo->concepto) }}" placeholder="Donativo, exorno floral, cera, manto…">
                    @error('concepto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="importe">Importe o valor (€)</label>
                    <input type="number" step="0.01" min="0" class="form-control @error('importe') is-invalid @enderror" id="importe" name="importe" value="{{ old('importe', $donativo->importe) }}">
                    @error('importe')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="destino">Para</label>
                    <input class="form-control" id="destino" name="destino" maxlength="150" list="lista-destinos" value="{{ old('destino', $donativo->destino) }}" placeholder="Besamanos, Semana Santa, bolsa de caridad…">
                    <datalist id="lista-destinos">
                        @foreach ($destinos as $destino)
                            <option value="{{ $destino }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="anonimo" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="anonimo" name="anonimo" value="1" @checked(old('anonimo', $donativo->anonimo))>
                        <label class="form-check-label" for="anonimo">Quiere ser anónimo</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="2" maxlength="2000">{{ old('observaciones', $donativo->observaciones) }}</textarea>
                </div>
                @if (! $donativo->exists)
                    @can('tesoreria.editar')
                        <div class="col-12">
                            <div class="border rounded-3 p-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="registrar_ingreso" name="registrar_ingreso" value="1" @checked(old('registrar_ingreso'))>
                                    <label class="form-check-label" for="registrar_ingreso">Apuntarlo como ingreso en tesorería (solo dinero)</label>
                                </div>
                                <div class="mt-2" style="max-width: 320px">
                                    <label class="form-label small" for="cuenta_id">Ingresado en</label>
                                    <select class="form-select form-select-sm" id="cuenta_id" name="cuenta_id">
                                        @foreach ($cuentas as $cuenta)
                                            <option value="{{ $cuenta->id }}">{{ $cuenta->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-text">Se usa la categoría de ingreso «Donativos» si existe.</div>
                            </div>
                        </div>
                    @endcan
                @endif
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('donativos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
