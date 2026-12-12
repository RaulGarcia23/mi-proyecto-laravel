@extends('layouts.app')

@section('titulo', 'Copia de seguridad')

@section('contenido')
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-cloud-download me-1"></i> Descargar una copia completa</div>
                <div class="card-body">
                    <p>Se descarga un fichero ZIP con <strong>toda la base de datos</strong> (hermanos, cuotas, tesorería, actas, inventario, usuarios…) y <strong>todos los ficheros</strong> (fotos y facturas), junto con instrucciones para restaurarla.</p>
                    <p class="text-muted small">Recomendación: haz una copia cada mes y siempre antes de cambios importantes, y guárdala fuera de este ordenador (un pendrive o una nube de la hermandad).</p>
                    <form method="post" action="{{ route('copias.descargar') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="contrasena">Contraseña para el ZIP (opcional)</label>
                                <input type="password" class="form-control @error('contrasena') is-invalid @enderror" id="contrasena" name="contrasena" autocomplete="new-password" minlength="8">
                                @error('contrasena')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contrasena_confirmation">Repite la contraseña</label>
                                <input type="password" class="form-control" id="contrasena_confirmation" name="contrasena_confirmation" autocomplete="new-password">
                            </div>
                            <div class="col-12 form-text mt-1">
                                Muy recomendable: la copia contiene datos personales y bancarios. Con contraseña se cifra en AES-256 y para abrirla hace falta un programa como 7-Zip. No la pierdas: sin ella no se puede recuperar.
                            </div>
                        </div>
                        <button class="btn btn-primary mt-4"><i class="bi bi-download me-1"></i> Generar y descargar</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Últimas copias</div>
                <ul class="list-group list-group-flush">
                    @forelse ($ultimas as $copia)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                {{ $copia->created_at?->format('d/m/Y H:i') }} · {{ $copia->description }}
                                <span class="small text-muted d-block">{{ $copia->causer?->getAttribute('name') ?? 'Automática' }}</span>
                            </span>
                            @if ($copia->getProperty('automatica'))
                                <span class="badge text-bg-info"><i class="bi bi-robot me-1"></i>Automática</span>
                            @elseif ($copia->getProperty('cifrada'))
                                <span class="badge text-bg-success"><i class="bi bi-lock me-1"></i>Cifrada</span>
                            @else
                                <span class="badge text-bg-secondary">Sin contraseña</span>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Todavía no se ha hecho ninguna copia.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-robot me-1"></i> Copias automáticas guardadas en el servidor</span>
                    <form method="post" action="{{ route('copias.crear') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Crear una ahora</button>
                    </form>
                </div>
                <div class="card-body small text-muted pb-0">
                    @if (config('resucitado.copias.automaticas'))
                        Se crea una copia cada {{ config('resucitado.copias.dias') }} días (los lunes a las 3:00 si el servidor tiene el programador de tareas, o al entrar alguien en la web si ha pasado ese tiempo) y se guardan las {{ config('resucitado.copias.conservar') }} más recientes.
                        Están en el mismo ordenador que la web: descarga alguna de vez en cuando y guárdala fuera.
                    @else
                        Las copias automáticas están desactivadas (COPIAS_AUTOMATICAS=false en .env).
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Fichero</th><th>Fecha</th><th class="text-end">Tamaño</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($automaticas as $copia)
                            <tr>
                                <td class="font-monospace small">{{ $copia['nombre'] }}</td>
                                <td>{{ $copia['fecha']->format('d/m/Y H:i') }}</td>
                                <td class="text-end">{{ number_format($copia['tamano'] / 1048576, 1, ',', '.') }} MB</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('copias.automatica', $copia['nombre']) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                    <form method="post" action="{{ route('copias.eliminar', $copia['nombre']) }}" class="d-inline" data-confirmar="¿Eliminar esta copia?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Todavía no hay copias automáticas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
