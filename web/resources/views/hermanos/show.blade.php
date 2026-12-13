@extends('layouts.app')

@section('titulo', $hermano->nombre_completo)
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a> / Nº {{ $hermano->numero }}
@endsection

@section('acciones')
    @can('hermanos.ver')
        <a href="{{ route('hermanos.ficha', $hermano->id) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-pdf me-1"></i> Ficha PDF</a>
        <a href="{{ route('hermanos.carnet', $hermano->id) }}" target="_blank" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Carnet de hermano para imprimir y recortar"><i class="bi bi-person-badge me-1"></i> Carnet</a>
        <a href="{{ route('hermanos.solicitud.hermano', $hermano->id) }}" target="_blank" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Hoja de alta rellena, para firmar"><i class="bi bi-file-earmark-text me-1"></i> Hoja de alta</a>
    @endcan
    @can('hermanos.editar')
        <a href="{{ route('hermanos.certificado', $hermano->id) }}" target="_blank" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Certificado de pertenencia y antigüedad, para firmar"><i class="bi bi-patch-check me-1"></i> Certificado</a>
        <a href="{{ route('hermanos.datos-personales', $hermano->id) }}" target="_blank" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Todo lo que la hermandad guarda de este hermano (derecho de acceso)"><i class="bi bi-shield-check me-1"></i> Sus datos (RGPD)</a>
    @endcan
    @can('usuarios.gestionar')
        @if ($hermano->baja && ! $hermano->anonimizado_en)
            <form method="post" action="{{ route('hermanos.anonimizar', $hermano->id) }}" data-confirmar="¿Borrar definitivamente los datos personales de este hermano? Se conservan número, sexo y fechas para las estadísticas. No se puede deshacer.">
                @csrf
                <button class="btn btn-outline-danger"><i class="bi bi-incognito me-1"></i> Anonimizar</button>
            </form>
        @endif
    @endcan
    @can('hermanos.editar')
        <a href="{{ route('hermanos.edit', $hermano->id) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Editar</a>
        @if ($hermano->baja)
            <form method="post" action="{{ route('hermanos.reactivar', $hermano->id) }}" data-confirmar="¿Reactivar a este hermano?">
                @csrf
                <button class="btn btn-success"><i class="bi bi-arrow-counterclockwise me-1"></i> Reactivar</button>
            </form>
        @else
            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-baja"><i class="bi bi-person-x me-1"></i> Dar de baja</button>
        @endif
        <form method="post" action="{{ route('hermanos.destroy', $hermano->id) }}" data-confirmar="¿Eliminar por completo la ficha nº {{ $hermano->numero }}? Solo es posible si se creó por error y no tiene recibos, papeletas ni nada asociado. No se puede deshacer.">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger" data-bs-toggle="tooltip" title="Eliminar la ficha (solo si se creó por error)"><i class="bi bi-trash"></i></button>
        </form>
    @endcan
@endsection

@section('contenido')
    @if ($solicitudBaja && ! $hermano->baja)
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
            <i class="bi bi-door-open"></i>
            <div class="me-auto">Ha solicitado la baja desde la zona de hermanos el <strong>{{ $solicitudBaja->created_at?->format('d/m/Y') }}</strong>{{ $solicitudBaja->motivo ? ': «'.$solicitudBaja->motivo.'»' : '.' }}</div>
            @can('hermanos.editar')
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-baja">Dar de baja</button>
            @endcan
        </div>
    @endif
    @if ($hermano->baja)
        <div class="alert alert-secondary d-flex align-items-center gap-2">
            <i class="bi bi-info-circle-fill"></i>
            <div>De baja desde el <strong>{{ $hermano->fecha_baja?->format('d/m/Y') ?? '—' }}</strong> · Motivo: <strong>{{ $hermano->causaBaja?->nombre ?? '—' }}</strong></div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <span class="avatar mb-3" style="width:84px;height:84px;font-size:2rem">{{ mb_substr($hermano->nombre, 0, 1) }}{{ mb_substr($hermano->apellido1, 0, 1) }}</span>
                    <h2 class="h5 mb-0">{{ $hermano->nombre_completo }}</h2>
                    <div class="text-muted mb-3">Hermano nº <strong class="text-primary">{{ $hermano->numero }}</strong></div>
                    <div class="d-flex justify-content-center flex-wrap gap-2">
                        <span class="badge {{ $hermano->baja ? 'text-bg-secondary' : 'text-bg-success' }}">{{ $hermano->baja ? 'Baja' : 'Activo' }}</span>
                        <span class="badge text-bg-light border">{{ $hermano->sexo_nombre }}</span>
                        @if ($hermano->edad !== null)
                            <span class="badge text-bg-light border">{{ $hermano->edad }} años</span>
                        @endif
                        @if ($hermano->costalero)
                            <span class="badge text-bg-warning">Costalero · {{ $hermano->trono?->nombre }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-bookmark-star me-1"></i> Hermandad</div>
                <div class="card-body">
                    <dl class="dato mb-0">
                        <dt>Año cofrade de alta</dt><dd>{{ $hermano->anioAlta?->nombre }}</dd>
                        <dt>Fecha de alta</dt><dd>{{ $hermano->fecha_alta?->format('d/m/Y') ?? '—' }}</dd>
                        <dt>Cabeza de familia</dt><dd>{{ $hermano->cabeza_familia ?: '—' }}</dd>
                        @if ($hermano->cargosJunta->isNotEmpty())
                            <dt>Cargos en junta</dt>
                            <dd>
                                @foreach ($hermano->cargosJunta as $cargo)
                                    <div>{{ $cargo->cargo?->nombre }} <span class="text-muted">({{ $cargo->anioCofrade?->nombre }})</span></div>
                                @endforeach
                            </dd>
                        @endif
                        @if ($tunicas->isNotEmpty())
                            <dt>Túnica</dt>
                            <dd>
                                @foreach ($tunicas->take(3) as $prestamo)
                                    <div>
                                        @can('enseres.ver')
                                            <a href="{{ route('tunicas.show', $prestamo->tunica_id) }}">{{ $prestamo->tunica->codigo }}</a>
                                        @else
                                            {{ $prestamo->tunica->codigo }}
                                        @endcan
                                        <span class="text-muted">talla {{ $prestamo->tunica->talla }} · {{ $prestamo->anioCofrade->nombre }}</span>
                                        @unless ($prestamo->fecha_devolucion)
                                            <span class="badge text-bg-primary">La tiene</span>
                                        @endunless
                                    </div>
                                @endforeach
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>
            @if ($papeletas->isNotEmpty())
                <div class="card mt-3">
                    <div class="card-header fw-semibold"><i class="bi bi-ticket-perforated me-1"></i> Papeletas de sitio</div>
                    <ul class="list-group list-group-flush small" style="max-height: 18rem; overflow: auto">
                        @foreach ($papeletas as $papeleta)
                            <li class="list-group-item d-flex justify-content-between gap-2">
                                <span class="fw-semibold text-nowrap">{{ $papeleta->estacion->anioCofrade->nombre }}</span>
                                <span class="text-end">{{ $papeleta->sitio->nombre }}{{ $papeleta->trono ? ' · '.$papeleta->trono->nombre : '' }}{{ $papeleta->tramo ? ' · tramo '.$papeleta->tramo : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-vcard me-1"></i> Datos personales y contacto</div>
                <div class="card-body">
                    <dl class="dato row mb-0">
                        <div class="col-sm-4"><dt>DNI / NIE</dt><dd>{{ $hermano->dni ?: '—' }}</dd></div>
                        <div class="col-sm-4"><dt>Fecha de nacimiento</dt><dd>{{ $hermano->fecha_nacimiento?->format('d/m/Y') ?? 'Desconocida' }}</dd></div>
                        <div class="col-sm-4"><dt>Teléfono</dt><dd>{{ $hermano->telefono ?: '—' }}@if ($hermano->telefono_fijo)<br>{{ $hermano->telefono_fijo }} <span class="text-muted">(fijo)</span>@endif</dd></div>
                        <div class="col-sm-8"><dt>Correo electrónico</dt><dd>@if ($hermano->email)<a href="mailto:{{ $hermano->email }}">{{ $hermano->email }}</a>@else — @endif</dd></div>
                        <div class="col-12"><dt>Domicilio</dt><dd>{{ $hermano->domicilio }}<br><span class="text-muted">{{ $hermano->direccion_completa }}</span></dd></div>
                        @if ($hermano->bautismo_parroquia)
                            <div class="col-12"><dt>Bautismo</dt><dd>{{ $hermano->bautismo_parroquia }}{{ $hermano->bautismo_fecha ? ', el '.$hermano->bautismo_fecha->format('d/m/Y') : '' }}<br><span class="text-muted">Libro {{ $hermano->bautismo_libro ?: '—' }} · folio {{ $hermano->bautismo_folio ?: '—' }} · nº {{ $hermano->bautismo_numero ?: '—' }}</span></dd></div>
                        @endif
                    </dl>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-bank me-1"></i> Datos de pago</div>
                <div class="card-body">
                    <dl class="dato row mb-0">
                        <div class="col-sm-6"><dt>Domicilio de pago</dt><dd>{{ $hermano->entidadPago?->descripcion ?? '—' }}</dd></div>
                        <div class="col-sm-6"><dt>DNI titular</dt><dd>{{ $hermano->titular_dni ?: '—' }}</dd></div>
                        <div class="col-sm-6"><dt>Titular de la cuenta</dt><dd>{{ $hermano->titular_nombre ?: ($hermano->iban ? $hermano->nombre_completo : '—') }}</dd></div>
                        <div class="col-sm-6"><dt>Orden de domiciliación</dt><dd>{{ $hermano->fecha_mandato?->format('d/m/Y') ?? '—' }}</dd></div>
                        <div class="col-sm-8"><dt>IBAN</dt><dd class="font-monospace">{{ \App\Support\Iban::formatear($hermano->iban) ?? '—' }}</dd></div>
                        <div class="col-sm-4"><dt>BIC</dt><dd class="font-monospace">{{ $hermano->bic ?: '—' }}</dd></div>
                    </dl>
                </div>
            </div>
            @if ($hermano->observaciones)
                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-journal-text me-1"></i> Observaciones</div>
                    <div class="card-body" style="white-space: pre-line">{{ $hermano->observaciones }}</div>
                </div>
            @endif
            @if ($recibos->isNotEmpty())
                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-cash-coin me-1"></i> Cuotas</div>
                    <div class="table-responsive" style="max-height: 16rem">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="sticky-top"><tr><th class="ps-3">Año</th><th>Recibo</th><th class="text-end">Importe</th><th>Estado</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($recibos as $recibo)
                                <tr>
                                    <td class="ps-3">{{ $recibo->anioCofrade->nombre }}</td>
                                    <td class="small text-muted">{{ $recibo->numero }}</td>
                                    <td class="text-end">@euros($recibo->importe)</td>
                                    <td><span class="badge text-bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$recibo->estado] ?? 'secondary' }}">{{ $recibo->estadoNombre() }}</span></td>
                                    <td class="text-end pe-3">
                                        @if ($recibo->estado === 'cobrado')
                                            <a href="{{ route('cuotas.cobro.justificante', $recibo->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Justificante de pago"><i class="bi bi-receipt"></i></a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            @if ($hermano->email)
                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-globe2 me-1"></i> Zona de hermanos</div>
                    <div class="card-body small">
                        @if ($cuentaPortal?->ultimo_acceso_en)
                            <p class="mb-2">Último acceso: <strong>{{ $cuentaPortal->ultimo_acceso_en->format('d/m/Y H:i') }}</strong>{{ $cuentaPortal->password ? ' · tiene contraseña' : '' }}</p>
                            <ul class="list-unstyled mb-0 text-muted">
                                @foreach ($accesosPortal as $acceso)
                                    <li>{{ $acceso->created_at?->format('d/m/Y H:i') }} · {{ $acceso->description }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted mb-0">Todavía no ha entrado en la zona de hermanos con {{ $hermano->email }}.</p>
                        @endif
                    </div>
                </div>
            @endif
            @can('usuarios.gestionar')
                <div class="card mb-3" id="acceso-gestion">
                    <div class="card-header fw-semibold"><i class="bi bi-shield-lock me-1"></i> Acceso a la gestión</div>
                    <div class="card-body">
                        <form method="post" action="{{ route('usuarios.hermano') }}" class="d-flex flex-wrap gap-2 align-items-center">
                            @csrf
                            <input type="hidden" name="hermano_id" value="{{ $hermano->id }}">
                            <label class="small text-muted" for="rol-gestion">Rol</label>
                            <select class="form-select form-select-sm w-auto" id="rol-gestion" name="rol" @disabled($hermano->baja && ! $rolGestion)>
                                <option value="">Sin acceso</option>
                                @foreach (\App\Services\UsuarioService::ROLES as $clave => $nombre)
                                    <option value="{{ $clave }}" @selected($rolGestion === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                            @unless ($usuarioGestion || $hermano->baja)
                                <div class="row g-2 w-100">
                                    <div class="col-12">
                                        <input type="email" class="form-control form-control-sm @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" maxlength="255" placeholder="{{ $hermano->email ?: 'Correo para entrar' }}" aria-label="Correo" autocomplete="off">
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="password" class="form-control form-control-sm @error('password') is-invalid @enderror" name="password" placeholder="Contraseña" aria-label="Contraseña" autocomplete="new-password">
                                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="password" class="form-control form-control-sm" name="password_confirmation" placeholder="Repite la contraseña" aria-label="Repite la contraseña" autocomplete="new-password">
                                    </div>
                                </div>
                            @endunless
                            <button class="btn btn-sm btn-outline-primary">Guardar</button>
                        </form>
                        @if ($usuarioGestion)
                            <p class="small text-muted mb-0 mt-2">
                                @if ($usuarioGestion->email)
                                    Entra con {{ $usuarioGestion->email }} y su contraseña.
                                @elseif ($hermano->email)
                                    Entra con {{ $hermano->email }} en la zona de hermanos y pulsa «Ir a la gestión».
                                @else
                                    <span class="text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1"></i>No tiene correo para entrar.</span>
                                @endif
                                <a href="{{ route('usuarios.edit', $usuarioGestion->id) }}">Cambiar correo o contraseña</a>
                            </p>
                        @elseif (! $hermano->baja)
                            <p class="small text-muted mb-0 mt-2">Para darle acceso indica una contraseña. Si dejas el correo vacío se usa el de su ficha.</p>
                        @endif
                    </div>
                </div>
            @endcan
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Historial de cambios</div>
                <ul class="list-group list-group-flush">
                    @forelse ($historial as $actividad)
                        <li class="list-group-item small">
                            <div class="d-flex justify-content-between">
                                <span><strong>{{ ['created' => 'Alta', 'updated' => 'Modificación', 'deleted' => 'Eliminación'][$actividad->event] ?? $actividad->event }}</strong> por {{ $actividad->causer?->name ?? 'sistema' }}</span>
                                <span class="text-muted">{{ $actividad->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($actividad->event === 'updated')
                                <div class="text-muted">
                                    @foreach (($actividad->attribute_changes['attributes'] ?? []) as $campo => $valor)
                                        <span class="me-2">{{ str_replace('_', ' ', $campo) }}: <s>{{ is_scalar($actividad->attribute_changes['old'][$campo] ?? null) ? $actividad->attribute_changes['old'][$campo] : '—' }}</s> → {{ is_scalar($valor) ? $valor : '—' }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted small">Sin cambios registrados desde la migración.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @can('hermanos.editar')
        @unless ($hermano->baja)
            <div class="modal fade" id="modal-baja" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form class="modal-content" method="post" action="{{ route('hermanos.baja', $hermano->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">Dar de baja a {{ $hermano->nombre_completo }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="fecha_baja">Fecha de baja</label>
                                <input type="date" class="form-control" id="fecha_baja" name="fecha_baja" value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div>
                                <label class="form-label" for="causa_baja_id">Motivo</label>
                                <select class="form-select" id="causa_baja_id" name="causa_baja_id" required>
                                    @foreach ($causasBaja as $causa)
                                        <option value="{{ $causa->id }}">{{ $causa->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button class="btn btn-danger"><i class="bi bi-person-x me-1"></i> Confirmar baja</button>
                        </div>
                    </form>
                </div>
            </div>
        @endunless
    @endcan
@endsection
