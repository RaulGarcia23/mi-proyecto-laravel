@extends('layouts.portal')

@section('titulo', 'Mis cuotas')

@section('pagina')
    <div class="card">
        <div class="card-header fw-semibold"><i class="bi bi-cash-coin me-1"></i> Recibos de cuota</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Año</th><th>Recibo</th><th>Forma de pago</th><th class="text-end">Importe</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse ($recibos as $recibo)
                    <tr>
                        <td>{{ $recibo->anioCofrade->nombre }}</td>
                        <td class="small text-muted">{{ $recibo->numero }}</td>
                        <td class="small">{{ $recibo->formaPagoNombre() }}</td>
                        <td class="text-end">@euros($recibo->importe)</td>
                        <td>
                            <span class="badge text-bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$recibo->estado] ?? 'secondary' }}">{{ $recibo->estadoNombre() }}</span>
                            @if ($recibo->fecha_cobro)<div class="small text-muted">{{ $recibo->fecha_cobro->format('d/m/Y') }}</div>@endif
                        </td>
                        <td class="text-end">
                            @if ($recibo->estado === 'cobrado')
                                <a href="{{ route('portal.cuotas.justificante', $recibo->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-receipt me-1"></i> Justificante</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay recibos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="small text-muted mt-3">Si ves algún error o tienes recibos pendientes, ponte en contacto con la tesorería de la Hermandad.</p>
@endsection
