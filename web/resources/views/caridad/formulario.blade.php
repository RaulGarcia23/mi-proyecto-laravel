@extends('layouts.app')

@section('titulo', $ayuda->exists ? 'Editar ayuda' : 'Nueva ayuda')
@section('migas')
    <a href="{{ route('caridad.index') }}">Caridad</a>
@endsection

@section('acciones')
    @if ($ayuda->exists)
        <form method="post" action="{{ route('caridad.destroy', $ayuda->id) }}" data-confirmar="¿Eliminar esta ayuda?">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar</button>
        </form>
    @endif
@endsection

@section('contenido')
    <div class="card" style="max-width: 820px">
        <div class="card-body">
            <form method="post" action="{{ $ayuda->exists ? route('caridad.update', $ayuda->id) : route('caridad.store') }}" class="row g-3">
                @csrf
                @if ($ayuda->exists)
                    @method('put')
                @endif
                <div class="col-md-4">
                    <label class="form-label" for="fecha">Fecha</label>
                    <input type="date" class="form-control @error('fecha') is-invalid @enderror" id="fecha" name="fecha" required max="{{ now()->toDateString() }}" value="{{ old('fecha', $ayuda->fecha?->format('Y-m-d')) }}">
                    @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tipo">Tipo</label>
                    <select class="form-select" id="tipo" name="tipo" required>
                        @foreach (\App\Models\Ayuda::TIPOS as $clave => $texto)
                            <option value="{{ $clave }}" @selected(old('tipo', $ayuda->tipo) === $clave)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="importe">Importe o valor (€)</label>
                    <input type="number" step="0.01" min="0" class="form-control @error('importe') is-invalid @enderror" id="importe" name="importe" value="{{ old('importe', $ayuda->importe) }}">
                    @error('importe')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="destinatario">Destinatario</label>
                    <input class="form-control @error('destinatario') is-invalid @enderror" id="destinatario" name="destinatario" maxlength="150" required value="{{ old('destinatario', $ayuda->destinatario) }}" placeholder="Iniciales o referencia: «Familia 3», «M. G. R.»">
                    @error('destinatario')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="entidad">A través de</label>
                    <input class="form-control" id="entidad" name="entidad" maxlength="150" list="lista-entidades" value="{{ old('entidad', $ayuda->entidad) }}" placeholder="Directa, Cáritas…">
                    <datalist id="lista-entidades">
                        @foreach ($entidades as $entidad)
                            <option value="{{ $entidad }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="col-12">
                    <label class="form-label" for="descripcion">Descripción</label>
                    <textarea class="form-control" id="descripcion" name="descripcion" rows="3" maxlength="2000">{{ old('descripcion', $ayuda->descripcion) }}</textarea>
                </div>
                @if (! $ayuda->exists)
                    @can('tesoreria.editar')
                        <div class="col-12">
                            <div class="border rounded-3 p-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="registrar_gasto" name="registrar_gasto" value="1" @checked(old('registrar_gasto'))>
                                    <label class="form-check-label" for="registrar_gasto">Apuntarla también como gasto en tesorería</label>
                                </div>
                                <div class="mt-2" style="max-width: 320px">
                                    <label class="form-label small" for="cuenta_id">Pagada desde</label>
                                    <select class="form-select form-select-sm @error('cuenta_id') is-invalid @enderror" id="cuenta_id" name="cuenta_id">
                                        @foreach ($cuentas as $cuenta)
                                            <option value="{{ $cuenta->id }}" @selected((int) old('cuenta_id') === $cuenta->id)>{{ $cuenta->nombre }}</option>
                                        @endforeach
                                    </select>
                                    @error('cuenta_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-text">Se usa la categoría de gasto «Caridad» u «Obra social» si existe. En tesorería no aparece el destinatario.</div>
                            </div>
                        </div>
                    @endcan
                @elseif ($ayuda->movimiento_id)
                    <div class="col-12 small text-success"><i class="bi bi-journal-check me-1"></i> Apuntada en tesorería. Si cambias el importe, cámbialo también allí.</div>
                @endif
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('caridad.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
