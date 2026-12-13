@extends('layouts.portal')

@section('titulo', 'Papeleta de sitio')

@section('pagina')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-ticket-perforated me-1"></i> Estación de penitencia {{ $estacion->anioCofrade->nombre }}</div>
                <div class="card-body">
                    @if ($papeleta)
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="display-6 fw-semibold text-primary">nº {{ $papeleta->numero }}</div>
                            <div>
                                <div class="fw-semibold">{{ $papeleta->sitio->nombre }}</div>
                                <div class="small text-muted">{{ $papeleta->trono?->nombre ?? 'Cortejo general' }}{{ $papeleta->tramo ? ' · tramo '.$papeleta->tramo : '' }}</div>
                                <div class="mt-1">@if ($papeleta->pagada)<span class="badge text-bg-success">Pagada</span>@else<span class="badge text-bg-warning">Pendiente de pago · @euros($papeleta->importe)</span>@endif</div>
                            </div>
                            <a href="{{ route('portal.papeleta.pdf', $papeleta->id) }}" target="_blank" class="btn btn-outline-primary ms-md-auto"><i class="bi bi-printer me-1"></i> Ver / imprimir</a>
                        </div>
                        @if ($estacion->observaciones)
                            <div class="alert alert-info small mt-4 mb-0"><i class="bi bi-info-circle me-1"></i>{!! nl2br(e($estacion->observaciones)) !!}</div>
                        @endif
                    @elseif ($solicitud && $solicitud->estado === 'pendiente')
                        <p class="mb-1">Has solicitado:</p>
                        <p class="fs-5 fw-semibold mb-1">{{ $solicitud->sitio->nombre }}{{ $solicitud->trono ? ' · '.$solicitud->trono->nombre : '' }}</p>
                        <p class="small text-muted">Enviada el {{ $solicitud->created_at?->translatedFormat('j \d\e F \a \l\a\s H:i') }}. <span class="badge text-bg-warning">{{ $solicitud->estadoNombre() }}</span></p>
                        @if ($solicitud->observaciones)
                            <p class="small">Observaciones: {{ $solicitud->observaciones }}</p>
                        @endif
                        <form method="post" action="{{ route('portal.papeleta.anular') }}" data-confirmar="¿Anular tu solicitud de papeleta?">
                            @csrf
                            @method('delete')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i> Anular solicitud</button>
                        </form>
                    @else
                        @if ($solicitud && $solicitud->estado === 'rechazada')
                            <div class="alert alert-warning small">
                                <i class="bi bi-exclamation-triangle me-1"></i> Tu solicitud de «{{ $solicitud->sitio->nombre }}» no se ha podido atender{{ $solicitud->motivo ? ': '.$solicitud->motivo : '.' }}
                                @if ($estacion->solicitudesAbiertas()) Puedes enviar otra. @endif
                            </div>
                        @endif

                        @if ($estacion->solicitudesAbiertas())
                            <p class="small text-muted">Elige el sitio en el que quieres ir en el cortejo. Secretaría revisará tu solicitud y te asignará el tramo.</p>
                            <form method="post" action="{{ route('portal.papeleta.solicitar') }}" class="row g-3">
                                @csrf
                                <div class="col-md-7">
                                    <label class="form-label" for="sitio_cortejo_id">Sitio en el cortejo *</label>
                                    <select class="form-select @error('sitio_cortejo_id') is-invalid @enderror" id="sitio_cortejo_id" name="sitio_cortejo_id" required>
                                        <option value="">Elige…</option>
                                        @foreach ($sitios as $sitio)
                                            @php($libres = $sitio->getAttribute('libres'))
                                            <option value="{{ $sitio->id }}" data-requiere-paso="{{ $sitio->requiere_paso ? '1' : '0' }}" @selected((int) old('sitio_cortejo_id') === $sitio->id) @disabled($libres === 0)>
                                                {{ $sitio->nombre }}{{ (float) $sitio->precio > 0 ? ' · '.\App\Support\Moneda::formatear($sitio->precio) : '' }}{{ $libres === null ? '' : ($libres === 0 ? ' · completo' : " · quedan {$libres}") }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('sitio_cortejo_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label" for="trono_id">Paso</label>
                                    <select class="form-select @error('trono_id') is-invalid @enderror" id="trono_id" name="trono_id">
                                        <option value="">—</option>
                                        @foreach ($tronos as $trono)
                                            <option value="{{ $trono->id }}" @selected((int) old('trono_id') === $trono->id)>{{ $trono->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Obligatorio en los sitios que van con un paso.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="observaciones">Observaciones</label>
                                    <input class="form-control" id="observaciones" name="observaciones" maxlength="255" value="{{ old('observaciones') }}" placeholder="Ej.: quiero ir junto a mi hermano nº 123, voy de promesa…">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-primary"><i class="bi bi-send me-1"></i> Enviar solicitud</button>
                                </div>
                            </form>
                        @else
                            <p class="text-muted mb-0">
                                Ahora mismo no está abierto el plazo para solicitar la papeleta de sitio.
                                @if ($estacion->solicitudes_desde && $estacion->solicitudes_desde->isFuture())
                                    Se abrirá el {{ $estacion->solicitudes_desde->translatedFormat('j \d\e F') }}.
                                @endif
                            </p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Información</div>
                <div class="card-body small">
                    @if (! $estacion->fecha && ! $estacion->hora('hora_salida') && ! $estacion->solicitudes_desde)
                        <p class="text-muted mb-0">Muy pronto publicaremos aquí la fecha y el plazo para pedir la papeleta.</p>
                    @endif
                    <dl class="dato mb-0">
                        @if ($estacion->fecha)
                            <dt>Fecha</dt><dd>{{ ucfirst($estacion->fecha->translatedFormat('l j \d\e F \d\e Y')) }}</dd>
                        @endif
                        @if ($estacion->hora('hora_salida'))
                            <dt>Salida</dt><dd>{{ $estacion->hora('hora_salida') }} h</dd>
                        @endif
                        @if ($estacion->solicitudes_desde)
                            <dt>Plazo de solicitud</dt>
                            <dd>Del {{ $estacion->solicitudes_desde->format('d/m/Y') }}{{ $estacion->solicitudes_hasta ? ' al '.$estacion->solicitudes_hasta->format('d/m/Y') : ' en adelante' }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header fw-semibold"><i class="bi bi-person-standing-dress me-1"></i> Túnica</div>
                <div class="card-body small">
                    @if ($tunica)
                        <p class="mb-0">Tienes la túnica <strong>{{ $tunica->tunica->codigo }}</strong> (talla {{ $tunica->tunica->talla }}) desde el {{ $tunica->fecha_entrega->format('d/m/Y') }}.</p>
                    @elseif ($solicitudTunica && $solicitudTunica->estado === 'pendiente')
                        <p class="mb-0">Has pedido túnica{{ $solicitudTunica->talla ? ' de talla '.$solicitudTunica->talla : '' }}. <span class="badge text-bg-warning">Pendiente</span></p>
                    @else
                        @if ($solicitudTunica && $solicitudTunica->estado === 'atendida')
                            <p class="text-success"><i class="bi bi-check-circle me-1"></i> Tu túnica está preparada: recógela en la Hermandad.</p>
                        @endif
                        <p class="text-muted">¿Necesitas que la Hermandad te preste una túnica? Pídela aquí.</p>
                        <form method="post" action="{{ route('portal.tunica') }}" class="row g-2">
                            @csrf
                            <div class="col-6">
                                <label class="form-label small mb-1" for="talla">Talla</label>
                                <select class="form-select form-select-sm" id="talla" name="talla">
                                    <option value="">No la sé</option>
                                    @foreach ($tallas as $talla)
                                        <option value="{{ $talla }}" @selected(old('talla') === $talla)>{{ $talla }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1" for="altura_cm">Altura (cm)</label>
                                <input type="number" min="80" max="230" class="form-control form-control-sm @error('altura_cm') is-invalid @enderror" id="altura_cm" name="altura_cm" value="{{ old('altura_cm') }}">
                            </div>
                            <div class="col-12">
                                <input class="form-control form-control-sm" name="observaciones" maxlength="255" value="{{ old('observaciones') }}" placeholder="Observaciones (opcional)" aria-label="Observaciones">
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-send me-1"></i> Pedir túnica</button></div>
                        </form>
                    @endif
                </div>
            </div>

            @if ($historial->isNotEmpty())
                <div class="card mt-4">
                    <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Mis papeletas</div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($historial as $anterior)
                            <li class="list-group-item d-flex justify-content-between gap-2">
                                <span class="fw-semibold">{{ $anterior->estacion->anioCofrade->nombre }}</span>
                                <span class="text-end">{{ $anterior->sitio->nombre }}{{ $anterior->trono ? ' · '.$anterior->trono->nombre : '' }}{{ $anterior->tramo ? ' · tramo '.$anterior->tramo : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
@endsection
