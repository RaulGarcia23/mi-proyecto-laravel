@extends('layouts.portal')

@section('titulo', 'Contraseña')

@section('pagina')
    <div class="row g-4">
        <div class="col-lg-6">
            <form method="post" action="{{ route('portal.contrasena.cambiar') }}" class="card">
                @csrf
                @method('put')
                <div class="card-header fw-semibold"><i class="bi bi-key me-1"></i> {{ $cuenta->password ? 'Cambiar contraseña' : 'Crear una contraseña' }}</div>
                <div class="card-body">
                    <p class="small text-muted">Entras con <strong>{{ $cuenta->email }}</strong>.@unless ($cuenta->password) Ahora mismo entras con Google, Microsoft o un enlace por correo; si quieres, crea una contraseña para entrar también con ella.@endunless</p>
                    @if ($cuenta->password)
                        <div class="mb-3">
                            <label class="form-label" for="password_actual">Contraseña actual</label>
                            <input type="password" class="form-control @error('password_actual') is-invalid @enderror" id="password_actual" name="password_actual" required autocomplete="current-password">
                            @error('password_actual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label" for="password">Nueva contraseña</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password">
                        <div class="form-text">Al menos 10 caracteres, con letras y números.</div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="password_confirmation">Repite la nueva contraseña</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                    </div>
                </div>
                <div class="card-footer border-0 pt-0 pb-4">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                </div>
            </form>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body small">
                    <dl class="dato mb-0">
                        <dt>Último acceso</dt>
                        <dd>{{ $cuenta->ultimo_acceso_en?->translatedFormat('j \d\e F \d\e Y, H:i') ?? '—' }}</dd>
                    </dl>
                    <p class="text-muted mb-0">Si ves un acceso que no reconoces, cambia la contraseña y avisa a secretaría.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
