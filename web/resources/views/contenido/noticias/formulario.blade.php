@extends('layouts.app')

@section('titulo', $noticia->exists ? 'Editar noticia' : 'Nueva noticia')
@section('migas')
    <a href="{{ route('contenido.noticias.index') }}">Noticias</a>
@endsection

@section('contenido')
    <form method="post" action="{{ $noticia->exists ? route('contenido.noticias.update', $noticia->id) : route('contenido.noticias.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($noticia->exists)
            @method('put')
        @endif
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label" for="titulo">Título *</label>
                            <input class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" maxlength="150" required value="{{ old('titulo', $noticia->titulo) }}" placeholder="Ej.: Solemne Triduo en honor a Ntra. Sra. del Alba">
                            @error('titulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="resumen">Resumen</label>
                            <textarea class="form-control @error('resumen') is-invalid @enderror" id="resumen" name="resumen" rows="2" maxlength="300" placeholder="Una o dos frases que se verán en la portada">{{ old('resumen', $noticia->resumen) }}</textarea>
                            @error('resumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="cuerpo">Texto *</label>
                            <div class="btn-toolbar gap-1 mb-2" role="toolbar" aria-label="Formato del texto">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-formato="negrita" data-editor="#cuerpo" title="Negrita"><i class="bi bi-type-bold"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-formato="cursiva" data-editor="#cuerpo" title="Cursiva"><i class="bi bi-type-italic"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-formato="titulo" data-editor="#cuerpo" title="Subtítulo"><i class="bi bi-type-h2"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-formato="lista" data-editor="#cuerpo" title="Lista"><i class="bi bi-list-ul"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-formato="enlace" data-editor="#cuerpo" title="Enlace"><i class="bi bi-link-45deg"></i></button>
                            </div>
                            <textarea class="form-control @error('cuerpo') is-invalid @enderror" id="cuerpo" name="cuerpo" rows="14" maxlength="30000" required>{{ old('cuerpo', $noticia->cuerpo) }}</textarea>
                            <div class="form-text">Selecciona un texto y pulsa un botón para darle formato: <code>**negrita**</code>, <code>*cursiva*</code>, <code>## subtítulo</code>, <code>- lista</code>, <code>[texto](https://…)</code>.</div>
                            @error('cuerpo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <div class="card mt-4">
                    <div class="card-header fw-semibold"><i class="bi bi-images me-1"></i> Galería de fotos</div>
                    <div class="card-body">
                        @if ($noticia->exists && $noticia->imagenes->isNotEmpty())
                            <div class="row g-2 mb-3">
                                @foreach ($noticia->imagenes as $foto)
                                    <div class="col-4 col-md-3">
                                        <label class="d-block position-relative galeria-miniatura">
                                            <img src="{{ route('contenido.noticias.galeria', [$noticia->id, $foto->id]) }}" alt="" class="img-fluid rounded" loading="lazy">
                                            <span class="form-check position-absolute top-0 start-0 m-1 bg-body rounded px-1">
                                                <input class="form-check-input" type="checkbox" name="quitar_galeria[]" value="{{ $foto->id }}" aria-label="Quitar esta foto">
                                                <span class="small">Quitar</span>
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <label class="zona-subida w-100 @error('galeria') border-danger @enderror @error('galeria.*') border-danger @enderror" for="galeria" data-zona-subida>
                            <i class="bi bi-images fs-1 text-primary"></i>
                            <span class="d-block fw-semibold mt-1">Añade fotos a la galería</span>
                            <span class="d-block small text-muted">Puedes elegir varias a la vez (hasta 12 cada vez) · JPG, PNG o WEBP · máximo 6 MB cada una</span>
                            <span class="d-block small mt-2 text-primary" data-nombre-fichero></span>
                            <input type="file" class="d-none" id="galeria" name="galeria[]" accept="image/jpeg,image/png,image/webp" multiple>
                        </label>
                        @error('galeria')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        @error('galeria.*')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card mb-4">
                    <div class="card-header fw-semibold"><i class="bi bi-broadcast me-1"></i> Publicación</div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="publicada" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="publicada" name="publicada" value="1" @checked(old('publicada', $noticia->publicada))>
                            <label class="form-check-label" for="publicada">Publicada en la web</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="destacada" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="destacada" name="destacada" value="1" @checked(old('destacada', $noticia->destacada))>
                            <label class="form-check-label" for="destacada">Destacada (sale la primera)</label>
                        </div>
                        <label class="form-label" for="publicada_en">Fecha de publicación</label>
                        <input type="datetime-local" class="form-control @error('publicada_en') is-invalid @enderror" id="publicada_en" name="publicada_en" value="{{ old('publicada_en', $noticia->publicada_en?->format('Y-m-d\TH:i')) }}">
                        <div class="form-text">Vacío = ahora. Si pones una fecha futura, se publicará ese día.</div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-image me-1"></i> Imagen</div>
                    <div class="card-body">
                        @if ($noticia->imagen)
                            <img src="{{ route('contenido.noticias.imagen', $noticia->id) }}" alt="" class="img-fluid rounded mb-3">
                            <div class="form-check mb-3">
                                <input type="hidden" name="quitar_imagen" value="0">
                                <input class="form-check-input" type="checkbox" id="quitar_imagen" name="quitar_imagen" value="1">
                                <label class="form-check-label" for="quitar_imagen">Quitar la imagen</label>
                            </div>
                        @endif
                        <label class="zona-subida w-100 @error('imagen') border-danger @enderror" for="imagen" data-zona-subida>
                            <i class="bi bi-cloud-arrow-up fs-1 text-primary"></i>
                            <span class="d-block fw-semibold mt-1">Arrastra una imagen o pulsa para elegirla</span>
                            <span class="d-block small text-muted">JPG, PNG o WEBP · máximo 6 MB</span>
                            <span class="d-block small mt-2 text-primary" data-nombre-fichero></span>
                            <input type="file" class="d-none" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                        </label>
                        @error('imagen')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="d-grid gap-2 mt-4">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('contenido.noticias.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </form>
@endsection
