@extends('layouts.app')

@php
    $editando = $comunicado->exists;
@endphp

@section('titulo', $editando ? 'Editar aviso' : 'Nuevo aviso')
@section('migas')
    <a href="{{ route('contenido.comunicados.index') }}">Avisos a hermanos</a>
@endsection

@section('contenido')
    <form method="post" action="{{ $editando ? route('contenido.comunicados.update', $comunicado->id) : route('contenido.comunicados.store') }}" class="card" style="max-width: 860px">
        @csrf
        @if ($editando)
            @method('put')
        @endif
        <div class="card-body row g-3">
            <div class="col-12">
                <label class="form-label" for="titulo">Título</label>
                <input class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" maxlength="150" value="{{ old('titulo', $comunicado->titulo) }}" required>
                @error('titulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="texto">Texto</label>
                <textarea class="form-control @error('texto') is-invalid @enderror" id="texto" name="texto" rows="8" maxlength="10000" required>{{ old('texto', $comunicado->texto) }}</textarea>
                <div class="form-text">Admite <strong>**negrita**</strong> y listas con <code>- </code>.</div>
                @error('texto')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="visible_desde">Visible desde</label>
                <input type="date" class="form-control @error('visible_desde') is-invalid @enderror" id="visible_desde" name="visible_desde" value="{{ old('visible_desde', $comunicado->visible_desde?->toDateString()) }}" required>
                @error('visible_desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="visible_hasta">Visible hasta <span class="text-muted">(opcional)</span></label>
                <input type="date" class="form-control @error('visible_hasta') is-invalid @enderror" id="visible_hasta" name="visible_hasta" value="{{ old('visible_hasta', $comunicado->visible_hasta?->toDateString()) }}">
                @error('visible_hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-4 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input type="hidden" name="importante" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="importante" name="importante" value="1" @checked(old('importante', $comunicado->importante))>
                    <label class="form-check-label" for="importante">Importante (sale destacado)</label>
                </div>
            </div>
        </div>
        <div class="card-footer bg-body d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
            <a href="{{ route('contenido.comunicados.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
