@extends('layouts.app')

@section('titulo', 'Remesa '.$remesa->referencia)
@section('migas')
    <a href="{{ route('cuotas.remesas.index') }}">Remesas SEPA</a> / {{ $remesa->referencia }}
@endsection

@section('acciones')
    @can('cuotas.editar')
        <a href="{{ route('cuotas.remesas.xml', $remesa->id) }}" class="btn btn-primary"><i class="bi bi-filetype-xml me-1"></i> Descargar fichero para el banco</a>
        @unless ($remesa->cobrada())
            <form method="post" action="{{ route('cuotas.remesas.destroy', $remesa->id) }}" data-confirmar="¿Eliminar la remesa? Sus recibos volverán a quedar pendientes para otra remesa.">
                @csrf
                @method('delete')
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
        @else
            <form method="post" action="{{ route('cuotas.remesas.deshacer', $remesa->id) }}" data-confirmar="¿Deshacer el cobro? Los recibos cobrados con esta remesa volverán a «pendiente»{{ $remesa->movimiento_id ? ' y se borrará el ingreso de tesorería' : '' }}.">
                @csrf
                <button class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i> Deshacer cobro</button>
            </form>
        @endunless
    @endcan
@endsection

@section('contenido')
    @php
        $total = $recibos->sum(fn ($r) => (float) $r->importe);
        $devueltos = $recibos->where('estado', 'devuelto');
    @endphp
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">Concepto</dt><dd class="col-sm-8">{{ $remesa->concepto }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">Fecha de cobro</dt><dd class="col-sm-8">{{ $remesa->fecha_cobro->format('d/m/Y') }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">Cuenta de abono</dt><dd class="col-sm-8">{{ $remesa->cuenta->nombre }} · {{ \App\Support\Iban::ocultar((string) $remesa->cuenta->iban) }}</dd>
                        <dt class="col-sm-4 text-muted fw-normal">Recibos</dt><dd class="col-sm-8">{{ $recibos->count() }} · <strong>@euros($total)</strong>@if ($devueltos->isNotEmpty()) <span class="text-danger">({{ $devueltos->count() }} devueltos)</span>@endif</dd>
                        <dt class="col-sm-4 text-muted fw-normal">Estado</dt>
                        <dd class="col-sm-8 mb-0">
                            <span class="badge text-bg-{{ $remesa->cobrada() ? 'success' : 'warning' }}">{{ \App\Models\Remesa::ESTADOS[$remesa->estado] ?? $remesa->estado }}</span>
                            @if ($remesa->movimiento)
                                · <a href="{{ route('tesoreria.movimientos.show', $remesa->movimiento->id) }}">ingreso registrado en tesorería</a>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            @can('cuotas.editar')
                @unless ($remesa->cobrada())
                    <form method="post" action="{{ route('cuotas.remesas.cobrada', $remesa->id) }}" class="card h-100" data-confirmar="¿Confirmas que el banco ya ha abonado la remesa?">
                        @csrf
                        <div class="card-body">
                            <h6 class="fw-semibold"><i class="bi bi-check2-circle me-1"></i> ¿Ya está cobrada?</h6>
                            <p class="small text-muted">Cuando el banco abone la remesa, márcala como cobrada. Los recibos que no se hayan devuelto pasan a «Cobrado».</p>
                            <div class="form-check mb-3">
                                <input type="hidden" name="registrar_ingreso" value="0">
                                <input class="form-check-input" type="checkbox" id="registrar_ingreso" name="registrar_ingreso" value="1" checked>
                                <label class="form-check-label" for="registrar_ingreso">Registrar el ingreso en tesorería</label>
                            </div>
                            <button class="btn btn-success w-100"><i class="bi bi-check-lg me-1"></i> Marcar como cobrada</button>
                        </div>
                    </form>
                @endunless
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3">Recibo</th><th>Hermano</th><th>Titular · IBAN</th><th>Mandato</th><th class="text-end">Importe</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @foreach ($recibos as $recibo)
                    <tr>
                        <td class="ps-3 font-monospace small">{{ $recibo->numero }}</td>
                        <td><a href="{{ route('hermanos.show', $recibo->hermano_id) }}" class="text-body">{{ $recibo->hermano->nombre_listado }}</a></td>
                        <td class="small">{{ $recibo->hermano->titular_nombre ?: $recibo->hermano->nombre_completo }}<div class="text-muted">{{ $recibo->hermano->iban_oculto }}</div></td>
                        <td class="small font-monospace">{{ \App\Services\GeneradorSepaService::referenciaMandato($recibo->hermano) }}</td>
                        <td class="text-end">@euros($recibo->importe)</td>
                        <td>
                            <span class="badge text-bg-{{ \App\Models\ReciboCuota::COLORES_ESTADO[$recibo->estado] ?? 'secondary' }}">{{ $recibo->estadoNombre() }}</span>
                            @if ($recibo->estado === 'devuelto')
                                <div class="small text-danger">{{ $recibo->motivoDevolucionNombre() }}</div>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @can('cuotas.editar')
                                @if ($recibo->estado !== 'devuelto')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-devolucion" data-accion="{{ route('cuotas.cobro.devolver', $recibo->id) }}" data-titulo="Devolución del recibo {{ $recibo->numero }}" title="Registrar devolución"><i class="bi bi-arrow-return-left"></i></button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @can('cuotas.editar')
        @include('cuotas._modal-devolucion')
    @endcan
@endsection
