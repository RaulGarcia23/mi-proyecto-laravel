@extends('layouts.app')

@php($editando = $usuario->exists)

@section('titulo', $editando ? 'Editar usuario' : 'Nuevo usuario')
@section('migas')
    <a href="{{ route('usuarios.index') }}">Usuarios</a>
@endsection

@section('contenido')
    <div class="card" style="max-width: 640px">
        <div class="card-body">
            <form method="post" action="{{ $editando ? route('usuarios.update', $usuario->id) : route('usuarios.store') }}">
                @csrf
                @if ($editando)
                    @method('put')
                @endif
                <div class="mb-3">
                    <label class="form-label" for="name">Nombre</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Correo electrónico</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $usuario->email ?? $usuario->hermano?->email) }}" required maxlength="255" autocomplete="off">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="rol">Rol</label>
                    <select class="form-select @error('rol') is-invalid @enderror" id="rol" name="rol" required>
                        @foreach ($roles as $valor => $texto)
                            <option value="{{ $valor }}" @selected(old('rol', $editando ? $usuario->getRoleNames()->first() : 'consulta') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label" for="password">Contraseña</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" @required(! $editando) autocomplete="new-password">
                        <div class="form-text">{{ $editando ? 'Déjala vacía para no cambiarla.' : 'Mínimo 10 caracteres, con letras y números.' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Repite la contraseña</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
