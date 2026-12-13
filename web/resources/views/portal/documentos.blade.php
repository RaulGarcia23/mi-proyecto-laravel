@extends('layouts.portal')

@section('titulo', 'Carnet y certificados')

@section('pagina')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-person-badge me-1"></i> Carnet de hermano</div>
                <div class="card-body">
                    <p class="small">Descárgalo, imprímelo y recórtalo. Lleva tu número de hermano y el año cofrade en curso.</p>
                    <a href="{{ route('portal.carnet') }}" target="_blank" class="btn btn-primary"><i class="bi bi-download me-1"></i> Descargar mi carnet</a>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-patch-check me-1"></i> Certificado de hermano</div>
                <div class="card-body">
                    <p class="small">Acredita que eres hermano, desde cuándo y tu antigüedad. Lo prepara y firma secretaría; aquí verás cuándo está listo para recogerlo.</p>
                    <form method="post" action="{{ route('portal.certificado') }}" class="d-flex flex-column gap-2">
                        @csrf
                        <label class="form-label small mb-0" for="motivo">¿Para qué lo necesitas? <span class="text-muted">(opcional)</span></label>
                        <input class="form-control @error('motivo') is-invalid @enderror" id="motivo" name="motivo" maxlength="255" value="{{ old('motivo') }}" placeholder="Ej.: para ser padrino de bautismo">
                        @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div><button class="btn btn-outline-primary"><i class="bi bi-send me-1"></i> Pedir certificado</button></div>
                    </form>
                </div>
                @if ($solicitudes->isNotEmpty())
                    <ul class="list-group list-group-flush small">
                        @foreach ($solicitudes as $solicitud)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span>Pedido el {{ $solicitud->created_at?->format('d/m/Y') }}{{ $solicitud->motivo ? ' · '.$solicitud->motivo : '' }}</span>
                                <span class="badge text-bg-{{ ['pendiente' => 'warning', 'preparado' => 'success', 'descartada' => 'secondary'][$solicitud->estado] ?? 'secondary' }}">{{ \App\Models\SolicitudCertificado::ESTADOS[$solicitud->estado] ?? $solicitud->estado }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
