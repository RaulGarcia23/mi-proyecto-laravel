@extends('layouts.portal')

@section('titulo', 'Zona de hermanos')

@section('pagina')
    @foreach ($comunicados as $comunicado)
        <div @class(['alert d-flex gap-2 align-items-start', 'alert-danger' => $comunicado->importante, 'alert-info' => ! $comunicado->importante])>
            <i class="bi bi-megaphone mt-1"></i>
            <div class="flex-grow-1">
                <strong>{{ $comunicado->titulo }}</strong>
                <div class="small">{{ \Illuminate\Support\Str::limit($comunicado->texto, 220) }}</div>
            </div>
            <a href="{{ route('portal.avisos') }}" class="small text-nowrap">Leer</a>
        </div>
    @endforeach
    <div class="row g-4">
        <div class="col-lg-8 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-ticket-perforated me-1"></i> Estación de penitencia {{ $estacion->anioCofrade->nombre }}</div>
                <div class="card-body">
                    @if ($papeleta)
                        <p class="mb-2">Tienes la <strong>papeleta nº {{ $papeleta->numero }}</strong>: {{ $papeleta->sitio->nombre }}{{ $papeleta->trono ? ' · '.$papeleta->trono->nombre : '' }}{{ $papeleta->tramo ? ' · tramo '.$papeleta->tramo : '' }}.</p>
                        <p class="small mb-3">@if ($papeleta->pagada)<span class="badge text-bg-success">Pagada</span>@else<span class="badge text-bg-warning">Pendiente de pago</span> Puedes pagarla en la secretaría de la Hermandad.@endif</p>
                        <a href="{{ route('portal.papeleta.pdf', $papeleta->id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1"></i> Ver mi papeleta</a>
                    @elseif ($solicitud && $solicitud->estado === 'pendiente')
                        <p class="mb-3">Has solicitado <strong>{{ $solicitud->sitio->nombre }}</strong>{{ $solicitud->trono ? ' en el paso '.$solicitud->trono->nombre : '' }}. Secretaría la revisará pronto.</p>
                        <a href="{{ route('portal.papeleta') }}" class="btn btn-sm btn-outline-primary">Ver mi solicitud</a>
                    @elseif ($estacion->solicitudesAbiertas())
                        <p class="mb-3">El plazo para solicitar la papeleta de sitio está abierto{{ $estacion->solicitudes_hasta ? ' hasta el '.$estacion->solicitudes_hasta->translatedFormat('j \d\e F') : '' }}.</p>
                        <a href="{{ route('portal.papeleta') }}" class="btn btn-primary"><i class="bi bi-send me-1"></i> Solicitar mi papeleta</a>
                    @else
                        <p class="text-muted mb-0">Ahora mismo no está abierto el plazo para solicitar la papeleta de sitio.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold d-flex justify-content-between">
                    <span><i class="bi bi-cash-coin me-1"></i> Cuotas</span>
                    <a href="{{ route('portal.cuotas') }}" class="small fw-normal">Ver todas</a>
                </div>
                <div class="card-body">
                    @if ($pendientes->isEmpty())
                        <p class="mb-0"><i class="bi bi-check-circle-fill text-success me-1"></i> Estás al corriente de pago. ¡Gracias!</p>
                    @else
                        <p class="mb-2">Tienes {{ $pendientes->count() === 1 ? '1 recibo pendiente' : $pendientes->count().' recibos pendientes' }}:</p>
                        <ul class="mb-0 small">
                            @foreach ($pendientes as $recibo)
                                <li>{{ $recibo->anioCofrade->nombre }} · @euros($recibo->importe) · {{ $recibo->estadoNombre() }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-person-vcard me-1"></i> Mis datos</div>
                <div class="card-body">
                    <dl class="dato mb-2">
                        <dt>Correo</dt><dd>{{ $hermano->email }}</dd>
                        <dt>Teléfono</dt><dd>{{ $hermano->telefono ?: '—' }}</dd>
                        <dt>Domicilio</dt><dd>{{ $hermano->domicilio }}<br><span class="small text-muted">{{ $hermano->direccion_completa }}</span></dd>
                        <dt>Hermano desde</dt><dd>{{ $hermano->fecha_alta?->translatedFormat('j \d\e F \d\e Y') ?? $hermano->anioAlta?->nombre }} <span class="text-muted">· {{ $antiguedad }} {{ $antiguedad === 1 ? 'año' : 'años' }}</span></dd>
                        @if ($papeletasSacadas > 0)
                            <dt>Papeletas de sitio</dt><dd>{{ $papeletasSacadas }} <a href="{{ route('portal.papeleta') }}" class="small">ver historial</a></dd>
                        @endif
                    </dl>
                    <a href="{{ route('portal.datos') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i> Actualizar mis datos</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-calendar3 me-1"></i> Próximos actos</div>
                <div class="card-body d-flex flex-column gap-3">
                    @forelse ($actos as $acto)
                        @include('web.partials.acto', ['acto' => $acto])
                    @empty
                        <p class="text-muted small mb-0">No hay actos programados próximamente.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
