@extends('layouts.app')

@section('titulo', 'Cambiar contraseña')

@section('contenido')
    <div class="card" style="max-width: 520px">
        <div class="card-body">
            <form method="post" action="{{ route('perfil.password') }}">
                @csrf
                @method('put')
                <div class="mb-3">
                    <label class="form-label" for="password_actual">Contraseña actual</label>
                    <input type="password" class="form-control @error('password_actual') is-invalid @enderror" id="password_actual" name="password_actual" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Nueva contraseña</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password">
                    <div class="form-text">Mínimo 10 caracteres, con letras y números.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password_confirmation">Repite la nueva contraseña</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                </div>
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
            </form>
        </div>
    </div>
@endsection
