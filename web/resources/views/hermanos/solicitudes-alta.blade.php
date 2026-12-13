@extends('layouts.app')

@section('titulo', 'Solicitudes de alta')
@section('migas')
    <a href="{{ route('hermanos.index') }}">Hermanos</a>
@endsection

@section('acciones')
    <a href="{{ route('web.alta') }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-globe2 me-1"></i> Ver el formulario de la web</a>
@endsection

@section('contenido')
    @if ($certificados->isNotEmpty())
        <div class="card mb-4 border-primary">
            <div class="card-header fw-semibold"><i class="bi bi-patch-check me-1"></i> Certificados pedidos desde la zona de hermanos ({{ $certificados->count() }})</div>
            <ul class="list-group list-group-flush">
                @foreach ($certificados as $certificado)
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            <a href="{{ route('hermanos.show', $certificado->hermano_id) }}" class="fw-semibold">nº {{ $certificado->hermano->numero }} · {{ $certificado->hermano->nombre_listado }}</a>
                            <span class="small text-muted d-block">{{ $certificado->created_at?->format('d/m/Y H:i') }}{{ $certificado->motivo ? ' · «'.$certificado->motivo.'»' : '' }}</span>
                        </span>
                        <span class="d-flex gap-1">
                            <a href="{{ route('hermanos.certificado', $certificado->hermano_id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i> Generar</a>
                            <form method="post" action="{{ route('hermanos.solicitudes-certificado.cerrar', [$certificado->id, 'preparado']) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip" title="Firmado y listo para recoger"><i class="bi bi-check-lg"></i></button>
                            </form>
                            <form method="post" action="{{ route('hermanos.solicitudes-certificado.cerrar', [$certificado->id, 'descartada']) }}" data-confirmar="¿Descartar esta petición de certificado?">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary" title="Descartar"><i class="bi bi-x-lg"></i></button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($bajas->isNotEmpty())
        <div class="card mb-4 border-danger">
            <div class="card-header fw-semibold"><i class="bi bi-door-open me-1"></i> Solicitudes de baja ({{ $bajas->count() }})</div>
            <ul class="list-group list-group-flush">
                @foreach ($bajas as $baja)
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            <a href="{{ route('hermanos.show', $baja->hermano_id) }}" class="fw-semibold">nº {{ $baja->hermano->numero }} · {{ $baja->hermano->nombre_listado }}</a>
                            @if ($baja->hermano->baja)<span class="badge text-bg-secondary ms-1">Ya está de baja</span>@endif
                            <span class="small text-muted d-block">{{ $baja->created_at?->format('d/m/Y H:i') }}{{ $baja->motivo ? ' · «'.$baja->motivo.'»' : '' }}</span>
                        </span>
                        <span class="d-flex gap-1">
                            @unless ($baja->hermano->baja)
                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modal-baja"
                                        data-accion="{{ route('hermanos.baja', $baja->hermano_id) }}" data-titulo="Dar de baja a {{ $baja->hermano->nombre_completo }}"><i class="bi bi-person-x me-1"></i> Dar de baja</button>
                            @endunless
                            <form method="post" action="{{ route('hermanos.solicitudes-baja.cerrar', [$baja->id, 'tramitada']) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-success" title="Marcar como tramitada"><i class="bi bi-check-lg"></i></button>
                            </form>
                            <form method="post" action="{{ route('hermanos.solicitudes-baja.cerrar', [$baja->id, 'descartada']) }}" data-confirmar="¿Descartar esta solicitud de baja?">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary" title="Descartar"><i class="bi bi-x-lg"></i></button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="modal fade" id="modal-baja" tabindex="-1" aria-labelledby="titulo-modal-baja" aria-hidden="true" data-modal-accion>
            <div class="modal-dialog">
                <form class="modal-content" method="post" action="#">
                    @csrf
                    <input type="hidden" name="volver_solicitudes" value="1">
                    <div class="modal-header">
                        <h5 class="modal-title" id="titulo-modal-baja" data-modal-titulo>Dar de baja</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="fecha_baja">Fecha de baja</label>
                            <input type="date" class="form-control" id="fecha_baja" name="fecha_baja" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div>
                            <label class="form-label" for="causa_baja_id">Motivo</label>
                            <select class="form-select" id="causa_baja_id" name="causa_baja_id" required>
                                @foreach ($causasBaja as $causa)
                                    <option value="{{ $causa->id }}" @selected(str_contains(mb_strtolower($causa->nombre), 'volunt'))>{{ $causa->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-text mt-2">La solicitud quedará marcada como tramitada.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-danger"><i class="bi bi-person-x me-1"></i> Confirmar baja</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header fw-semibold"><i class="bi bi-inbox me-1"></i> Pendientes ({{ $pendientes->count() }})</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Solicitante</th><th>Contacto</th><th>Domicilio</th><th>Recibida</th><th></th></tr></thead>
                <tbody>
                @forelse ($pendientes as $solicitud)
                    <tr>
                        <td>
                            <span class="fw-semibold">{{ $solicitud->nombreCompleto() }}</span>
                            <div class="small text-muted">{{ $solicitud->edad() }} años{{ $solicitud->dni ? ' · '.$solicitud->dni : '' }}{{ $solicitud->tutor ? ' · autoriza '.$solicitud->tutor : '' }}</div>
                            @if ($solicitud->bautismo_parroquia)
                                <div class="small text-muted">Bautizado/a en {{ $solicitud->bautismo_parroquia }} el {{ $solicitud->bautismo_fecha?->format('d/m/Y') }} · libro {{ $solicitud->bautismo_libro }}, folio {{ $solicitud->bautismo_folio }}, nº {{ $solicitud->bautismo_numero }}</div>
                            @endif
                            @if ($solicitud->observaciones)<div class="small fst-italic">«{{ $solicitud->observaciones }}»</div>@endif
                        </td>
                        <td class="small">{{ $solicitud->email }}<div>{{ $solicitud->telefono }}</div>@if ($solicitud->telefono_fijo)<div>{{ $solicitud->telefono_fijo }} (fijo)</div>@endif</td>
                        <td class="small">{{ $solicitud->domicilio }}<div class="text-muted">{{ trim($solicitud->codigo_postal.' '.$solicitud->localidad) }}</div>@if ($solicitud->iban)<div class="text-muted font-monospace">{{ \App\Support\Iban::ocultar($solicitud->iban) }}</div>@endif</td>
                        <td class="small text-nowrap">{{ $solicitud->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('hermanos.create', ['solicitud' => $solicitud->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i> Dar de alta</a>
                            <form method="post" action="{{ route('hermanos.solicitudes-alta.descartar', $solicitud->id) }}" class="d-inline" data-confirmar="¿Descartar la solicitud de {{ $solicitud->nombreCompleto() }}?">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger" title="Descartar"><i class="bi bi-x-lg"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">No hay solicitudes pendientes.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($tramitadas->isNotEmpty())
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Últimas tramitadas</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                    @foreach ($tramitadas as $solicitud)
                        <tr>
                            <td>{{ $solicitud->nombreCompleto() }}</td>
                            <td class="small text-muted">{{ $solicitud->created_at?->format('d/m/Y') }}</td>
                            <td>
                                @if ($solicitud->hermano)
                                    <a href="{{ route('hermanos.show', $solicitud->hermano_id) }}" class="badge text-bg-success text-decoration-none">Hermano nº {{ $solicitud->hermano->numero }}</a>
                                @else
                                    <span class="badge text-bg-secondary">{{ \App\Models\SolicitudAlta::ESTADOS[$solicitud->estado] ?? $solicitud->estado }}</span>
                                    @if ($solicitud->estado === 'descartada')
                                        <form method="post" action="{{ route('hermanos.solicitudes-alta.recuperar', $solicitud->id) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-link py-0">Recuperar</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
