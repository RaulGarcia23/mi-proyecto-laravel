@extends('layouts.app')

@section('titulo', $titular->exists ? 'Editar titular' : 'Nuevo titular')
@section('migas')
    <a href="{{ route('contenido.titulares.index') }}">Titulares</a>
@endsection

@section('contenido')
    <form method="post" action="{{ $titular->exists ? route('contenido.titulares.update', $titular->id) : route('contenido.titulares.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($titular->exists)
            @method('put')
        @endif
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body row g-3">
                        <div class="col-md-9">
                            <label class="form-label" for="nombre">Nombre *</label>
                            <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" maxlength="150" required value="{{ old('nombre', $titular->nombre) }}" placeholder="Ej.: Cristo Salvador Resucitado">
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="orden">Orden *</label>
                            <input type="number" min="0" max="999" class="form-control @error('orden') is-invalid @enderror" id="orden" name="orden" required value="{{ old('orden', $titular->orden) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="subtitulo">Advocación o subtítulo</label>
                            <input class="form-control" id="subtitulo" name="subtitulo" maxlength="150" value="{{ old('subtitulo', $titular->subtitulo) }}" placeholder="Ej.: Titular cristífero de la Hermandad">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="autor">Autor</label>
                            <input class="form-control" id="autor" name="autor" maxlength="150" value="{{ old('autor', $titular->autor) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fecha_hechura">Fecha de hechura</label>
                            <input class="form-control" id="fecha_hechura" name="fecha_hechura" maxlength="60" value="{{ old('fecha_hechura', $titular->fecha_hechura) }}" placeholder="Ej.: 1998">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="descripcion">Descripción e historia</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="10" maxlength="10000">{{ old('descripcion', $titular->descripcion) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-image me-1"></i> Fotografía</div>
                    <div class="card-body">
                        @if ($titular->imagen)
                            <img src="{{ route('web.imagen.titular', $titular->id) }}" alt="" class="img-fluid rounded mb-3">
                            <div class="form-check mb-3">
                                <input type="hidden" name="quitar_imagen" value="0">
                                <input class="form-check-input" type="checkbox" id="quitar_imagen" name="quitar_imagen" value="1">
                                <label class="form-check-label" for="quitar_imagen">Quitar la fotografía</label>
                            </div>
                        @endif
                        <label class="zona-subida w-100 @error('imagen') border-danger @enderror" for="imagen" data-zona-subida>
                            <i class="bi bi-cloud-arrow-up fs-1 text-primary"></i>
                            <span class="d-block fw-semibold mt-1">Arrastra una foto o pulsa para elegirla</span>
                            <span class="d-block small text-muted">JPG, PNG o WEBP · máximo 6 MB</span>
                            <span class="d-block small mt-2 text-primary" data-nombre-fichero></span>
                            <input type="file" class="d-none" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                        </label>
                        @error('imagen')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="d-grid gap-2 mt-4">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('contenido.titulares.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </form>
@endsection
