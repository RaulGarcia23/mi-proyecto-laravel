@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('acciones')
    <a href="{{ route('usuarios.create') }}" class="btn btn-outline-secondary"><i class="bi bi-person-plus me-1"></i> Usuario sin ficha de hermano</a>
@endsection

@section('contenido')
    <div class="card mb-4">
        <div class="card-header fw-semibold"><i class="bi bi-shield-plus me-1"></i> Dar acceso a la gestión a un hermano</div>
        <div class="card-body">
            <form method="post" action="{{ route('usuarios.hermano') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-8">
                    <label class="form-label" for="acceso-hermano">Hermano</label>
                    <x-selector-hermano campo="hermano_id" valor="id" id="acceso-hermano" requerido />
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="acceso-rol">Rol</label>
                    <select class="form-select" id="acceso-rol" name="rol" required>
                        @foreach ($roles as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old('rol') === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="acceso-email">Correo</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="acceso-email" name="email" value="{{ old('email') }}" maxlength="255" placeholder="El de su ficha" autocomplete="off">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="acceso-password">Contraseña</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="acceso-password" name="password" autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="acceso-password-confirmation">Repite la contraseña</label>
                    <input type="password" class="form-control" id="acceso-password-confirmation" name="password_confirmation" autocomplete="new-password">
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Dar acceso</button></div>
            </form>
            <p class="form-text mb-0 mt-2">
                Si el hermano aún no tiene usuario, indica una contraseña (mínimo 10 caracteres, con letras y números). Si dejas el correo vacío se usa el de su ficha.
                El hermano <a href="{{ route('login') }}" target="_blank">inicia sesión</a> con ese correo y contraseña (o con su cuenta de la zona de hermanos, Google o Microsoft)
                y entra directamente en la gestión con los permisos de su rol.
            </p>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3">Nombre</th><th>Accede con</th><th>Rol</th><th></th></tr></thead>
                <tbody>
                @foreach ($usuarios as $usuario)
                    <tr>
                        <td class="ps-3 fw-semibold">
                            {{ $usuario->name }}
                            @if ($usuario->hermano)
                                <div class="small fw-normal"><a href="{{ route('hermanos.show', $usuario->hermano_id) }}">Hermano nº {{ $usuario->hermano->numero }}</a></div>
                            @endif
                        </td>
                        <td class="small">
                            @if ($usuario->email)
                                {{ $usuario->email }}
                            @elseif ($usuario->hermano?->email)
                                {{ $usuario->hermano->email }} <span class="text-muted">(zona de hermanos)</span>
                            @elseif ($usuario->hermano)
                                <span class="text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1"></i>Sin correo en su ficha</span>
                            @endif
                        </td>
                        <td>
                            @foreach ($usuario->roles as $rol)
                                <span class="badge text-bg-primary">{{ $roles[$rol->name] ?? $rol->name }}</span>
                            @endforeach
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('usuarios.edit', $usuario->id) }}" class="btn btn-sm btn-outline-secondary" title="Cambiar"><i class="bi bi-pencil"></i></a>
                            @unless ($usuario->is(auth()->user()))
                                <form method="post" action="{{ route('usuarios.destroy', $usuario->id) }}" class="d-inline" data-confirmar="¿Quitar el acceso a {{ $usuario->name }}?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-sm btn-outline-danger" title="Quitar acceso"><i class="bi bi-trash"></i></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($usuarios->hasPages())
            <div class="card-footer bg-body">{{ $usuarios->links() }}</div>
        @endif
    </div>
@endsection
