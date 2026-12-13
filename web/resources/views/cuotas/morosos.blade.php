@extends('layouts.app')

@section('titulo', 'Recibos pendientes y devueltos')
@section('migas')
    <a href="{{ route('cuotas.cobro') }}">Cobro de cuotas</a> / Morosos
@endsection

@section('acciones')
    <a href="{{ route('cuotas.morosos', array_filter(['incluir_actual' => $incluirActual ? 1 : null, 'anios' => $minimoAnios > 1 ? $minimoAnios : null, 'formato' => 'pdf'])) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('cuotas.morosos', array_filter(['incluir_actual' => $incluirActual ? 1 : null, 'anios' => $minimoAnios > 1 ? $minimoAnios : null, 'formato' => 'xlsx'])) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
@endsection

@section('contenido')
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="btn-group" role="group" aria-label="Qué incluir">
                <a href="{{ route('cuotas.morosos', array_filter(['anios' => $minimoAnios > 1 ? $minimoAnios : null])) }}" @class(['btn', 'btn-primary' => ! $incluirActual, 'btn-outline-primary' => $incluirActual])>Años anteriores y devoluciones</a>
                <a href="{{ route('cuotas.morosos', array_filter(['incluir_actual' => 1, 'anios' => $minimoAnios > 1 ? $minimoAnios : null])) }}" @class(['btn', 'btn-primary' => $incluirActual, 'btn-outline-primary' => ! $incluirActual])>Incluir pendientes de {{ $actual->nombre }}</a>
            </div>
            <form method="get" class="d-flex align-items-center gap-2">
                @if ($incluirActual)
                    <input type="hidden" name="incluir_actual" value="1">
                @endif
                <label for="anios" class="small text-nowrap">Con al menos</label>
                <select id="anios" name="anios" class="form-select form-select-sm" data-autoenviar style="width: auto">
                    @foreach ([1, 2, 3, 4, 5] as $n)
                        <option value="{{ $n }}" @selected($minimoAnios === $n)>{{ $n }} {{ $n === 1 ? 'año' : 'años' }}</option>
                    @endforeach
                </select>
                <span class="small text-nowrap">sin pagar</span>
            </form>
            <div class="ms-auto text-end">
                <div class="fs-4 fw-bold text-danger">@euros($morosos->sum('total'))</div>
                <div class="small text-muted">{{ $morosos->count() }} {{ $morosos->count() === 1 ? 'hermano' : 'hermanos' }} con recibos sin cobrar</div>
            </div>
        </div>
    </div>

    <form method="post" id="form-impago" action="{{ route('cuotas.morosos.cartas') }}" target="_blank">
        @csrf
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3" style="width: 40px"><input class="form-check-input" type="checkbox" data-marcar-todos="ids[]" aria-label="Marcar todos"></th><th>Hermano</th><th>Teléfono</th><th>Recibos</th><th class="text-end pe-3">Deuda</th></tr></thead>
                <tbody>
                @forelse ($morosos as $moroso)
                    <tr>
                        <td class="ps-3">
                            <input class="form-check-input" type="checkbox" name="ids[]" value="{{ $moroso['hermano']->id }}" aria-label="Marcar a {{ $moroso['hermano']->nombre_listado }}" @disabled($moroso['hermano']->baja)>
                        </td>
                        <td>
                            <a href="{{ route('hermanos.show', $moroso['hermano']->id) }}" class="fw-semibold text-body">{{ $moroso['hermano']->nombre_listado }}</a>
                            <div class="small text-muted">Nº {{ $moroso['hermano']->numero }}{{ $moroso['hermano']->baja ? ' · de baja' : '' }}</div>
                        </td>
                        <td class="small">{{ $moroso['hermano']->telefono }}</td>
                        <td>
                            @foreach ($moroso['recibos'] as $recibo)
                                <span class="badge text-bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$recibo->estado] }} fw-normal me-1" title="{{ $recibo->estadoNombre() }}{{ $recibo->motivoDevolucionNombre() ? ': '.$recibo->motivoDevolucionNombre() : '' }}">{{ $recibo->anioCofrade->nombre }} · @euros($recibo->importe)</span>
                            @endforeach
                        </td>
                        <td class="text-end pe-3 fw-bold">@euros($moroso['total'])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-emoji-smile fs-3 d-block mb-2"></i>No hay recibos pendientes de cobro.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($morosos->isNotEmpty())
            <div class="card-footer bg-body">
                @error('ids')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <div class="d-flex flex-wrap align-items-end gap-3">
                    <button class="btn btn-outline-secondary" formaction="{{ route('cuotas.morosos.cartas') }}" formtarget="_blank"><i class="bi bi-envelope-paper me-1"></i> Carta de aviso a los marcados</button>
                    @can('hermanos.editar')
                        <div class="vr d-none d-md-block"></div>
                        <div>
                            <label class="form-label small mb-1" for="fecha_baja">Fecha de baja</label>
                            <input type="date" class="form-control form-control-sm" id="fecha_baja" name="fecha_baja" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}">
                        </div>
                        <div>
                            <label class="form-label small mb-1" for="causa_baja_id">Causa</label>
                            <select class="form-select form-select-sm" id="causa_baja_id" name="causa_baja_id">
                                @foreach ($causas as $causa)
                                    <option value="{{ $causa->id }}" @selected($causaSugerida === $causa->id)>{{ $causa->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="anular_recibos" name="anular_recibos" value="1" checked>
                            <label class="form-check-label small" for="anular_recibos">Anular sus recibos pendientes</label>
                        </div>
                        <button class="btn btn-danger" formaction="{{ route('cuotas.morosos.baja') }}" formtarget="_self" data-confirmar="Los hermanos marcados pasarán a estar de baja. Se puede deshacer reactivándolos uno a uno desde su ficha." data-confirmar-boton="Dar de baja"><i class="bi bi-person-x me-1"></i> Dar de baja a los marcados</button>
                    @endcan
                </div>
            </div>
        @endif
    </div>
    </form>
@endsection
