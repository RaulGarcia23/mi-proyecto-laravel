@extends('layouts.app')

@section('titulo', $producto ? 'Editar producto' : 'Nuevo producto')
@section('migas')
    <a href="{{ route('ventas.index') }}">Ventas de recuerdos</a>
@endsection

@section('contenido')
    <div class="card" style="max-width: 640px">
        <div class="card-body">
            <form method="post" action="{{ $producto ? route('ventas.productos.update', $producto->id) : route('ventas.productos.store') }}" class="row g-3">
                @csrf
                @if ($producto)
                    @method('put')
                @endif
                <div class="col-12">
                    <label class="form-label" for="nombre">Nombre</label>
                    <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="150" required value="{{ old('nombre', $producto?->nombre) }}" placeholder="Medalla de hermano, estampa, rosario…">
                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="precio">Precio (€)</label>
                    <input type="number" step="0.01" min="0" class="form-control @error('precio') is-invalid @enderror" id="precio" name="precio" required value="{{ old('precio', $producto?->precio) }}">
                    @error('precio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @if ($producto)
                    <div class="col-md-6">
                        <span class="form-label d-block">Stock</span>
                        <div class="form-control-plaintext">{{ $producto->stock }} unidades <span class="small text-muted">(se cambia desde la lista)</span></div>
                    </div>
                @else
                    <div class="col-md-6">
                        <label class="form-label" for="stock">Unidades que hay</label>
                        <input type="number" min="0" class="form-control" id="stock" name="stock" value="{{ old('stock', 0) }}">
                    </div>
                @endif
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1" @checked(old('activo', $producto?->activo ?? true))>
                        <label class="form-check-label" for="activo">Se vende</label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
