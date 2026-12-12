@extends('layouts.app')

@section('titulo', $enser->exists ? 'Editar enser' : 'Nuevo enser')
@section('migas')
    <a href="{{ route('enseres.index') }}">Inventario</a>{{ $enser->exists ? ' / '.$enser->codigo : '' }}
@endsection

@section('contenido')
    <form method="post" action="{{ $enser->exists ? route('enseres.update', $enser->id) : route('enseres.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($enser->exists)
            @method('put')
        @endif
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-box-seam me-1"></i> Datos del enser</div>
                    <div class="card-body row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="codigo">Código</label>
                            <input class="form-control font-monospace text-uppercase @error('codigo') is-invalid @enderror" id="codigo" name="codigo" maxlength="20" value="{{ old('codigo', $enser->codigo) }}">
                            @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-9">
                            <label class="form-label" for="nombre">Nombre *</label>
                            <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="150" required value="{{ old('nombre', $enser->nombre) }}" placeholder="Ej.: Estandarte corporativo">
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="categoria">Categoría</label>
                            <input class="form-control" id="categoria" name="categoria" maxlength="60" list="lista-categorias" value="{{ old('categoria', $enser->categoria) }}">
                            <datalist id="lista-categorias">
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="ubicacion">Ubicación</label>
                            <input class="form-control" id="ubicacion" name="ubicacion" maxlength="150" list="lista-ubicaciones" value="{{ old('ubicacion', $enser->ubicacion) }}" placeholder="Ej.: Almacén, vitrina 2">
                            <datalist id="lista-ubicaciones">
                                @foreach ($ubicaciones as $ubicacion)
                                    <option value="{{ $ubicacion }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3" maxlength="5000" placeholder="Material, medidas, autor, época…">{{ old('descripcion', $enser->descripcion) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="estado">Estado *</label>
                            <select class="form-select" id="estado" name="estado" required>
                                @foreach (\App\Models\Enser::ESTADOS as $clave => $nombre)
                                    <option value="{{ $clave }}" @selected(old('estado', $enser->estado) === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="cantidad">Cantidad *</label>
                            <input type="number" min="1" class="form-control @error('cantidad') is-invalid @enderror" id="cantidad" name="cantidad" required value="{{ old('cantidad', $enser->cantidad) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="fecha_adquisicion">Adquisición</label>
                            <input type="date" class="form-control @error('fecha_adquisicion') is-invalid @enderror" id="fecha_adquisicion" name="fecha_adquisicion" value="{{ old('fecha_adquisicion', $enser->fecha_adquisicion?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="valor">Valor unitario (€)</label>
                            <input type="number" step="0.01" min="0" class="form-control @error('valor') is-invalid @enderror" id="valor" name="valor" value="{{ old('valor', $enser->valor) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="procedencia">Procedencia</label>
                            <input class="form-control" id="procedencia" name="procedencia" maxlength="150" value="{{ old('procedencia', $enser->procedencia) }}" placeholder="Compra, donación de…, taller de…">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="observaciones">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="2" maxlength="5000">{{ old('observaciones', $enser->observaciones) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-camera me-1"></i> Foto</div>
                    <div class="card-body">
                        @if ($enser->foto)
                            <img src="{{ route('enseres.foto', $enser->id) }}" alt="" class="img-fluid rounded mb-3">
                            <div class="form-check mb-3">
                                <input type="hidden" name="quitar_foto" value="0">
                                <input class="form-check-input" type="checkbox" id="quitar_foto" name="quitar_foto" value="1">
                                <label class="form-check-label" for="quitar_foto">Quitar la foto</label>
                            </div>
                        @endif
                        <label class="zona-subida w-100 @error('foto') border-danger @enderror" for="foto" data-zona-subida>
                            <i class="bi bi-cloud-arrow-up fs-1 text-primary"></i>
                            <span class="d-block fw-semibold mt-1">Arrastra una foto o pulsa para elegirla</span>
                            <span class="d-block small text-muted">JPG, PNG o WEBP · máximo 6 MB · desde el móvil puedes hacerla al momento</span>
                            <span class="d-block small mt-2 text-primary" data-nombre-fichero></span>
                            <input type="file" class="d-none" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" capture="environment">
                        </label>
                        @error('foto')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        <div class="form-check form-switch mt-3">
                            <input type="hidden" name="visible_web" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="visible_web" name="visible_web" value="1" @checked(old('visible_web', $enser->visible_web))>
                            <label class="form-check-label" for="visible_web">Mostrar en el patrimonio de la web pública</label>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-4">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ $enser->exists ? route('enseres.show', $enser->id) : route('enseres.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </form>
@endsection
