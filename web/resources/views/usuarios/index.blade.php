@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('acciones')
    <a href="{{ route('usuarios.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Nuevo usuario</a>
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th class="ps-3">Nombre</th><th>Correo</th><th>Rol</th><th></th></tr></thead>
                <tbody>
                @foreach ($usuarios as $usuario)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $usuario->name }}</td>
                        <td>{{ $usuario->email }}</td>
                        <td>
                            @foreach ($usuario->roles as $rol)
                                <span class="badge text-bg-primary">{{ $roles[$rol->name] ?? $rol->name }}</span>
                            @endforeach
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('usuarios.edit', $usuario->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            @unless ($usuario->is(auth()->user()))
                                <form method="post" action="{{ route('usuarios.destroy', $usuario->id) }}" class="d-inline" data-confirmar="¿Eliminar el usuario {{ $usuario->email }}?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
