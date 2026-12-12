@extends('layouts.app')

@section('titulo', $movimiento->concepto)
@section('migas')
    <a href="{{ route('tesoreria.movimientos.index') }}">Ingresos y gastos</a> / {{ $movimiento->fecha->format('d/m/Y') }}
@endsection

@section('acciones')
    @can('tesoreria.editar')
        <a href="{{ route('tesoreria.movimientos.edit', $movimiento->id) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Editar</a>
        <form method="post" action="{{ route('tesoreria.movimientos.destroy', $movimiento->id) }}" data-confirmar="¿Eliminar este movimiento y su factura?">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
        </form>
    @endcan
@endsection

@section('contenido')
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-body text-center py-4">
                    <span @class(['badge mb-2', 'text-bg-danger' => $movimiento->esGasto(), 'text-bg-success' => ! $movimiento->esGasto()])>{{ \App\Models\Movimiento::TIPOS[$movimiento->tipo] }}</span>
                    <div @class(['display-6 fw-bold', 'text-danger' => $movimiento->esGasto(), 'text-success' => ! $movimiento->esGasto()])>@euros($movimiento->importeConSigno())</div>
                    <div class="text-muted">{{ $movimiento->categoria->nombre }}</div>
                    @if ($movimiento->estado === 'pendiente')
                        <span class="badge text-bg-warning mt-2">Pendiente</span>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <dl class="dato mb-0">
                        <dt>Fecha</dt><dd>{{ $movimiento->fecha->format('d/m/Y') }} · año cofrade {{ $movimiento->anioCofrade->nombre }}</dd>
                        <dt>Cuenta</dt><dd>{{ $movimiento->cuenta->nombre }}</dd>
                        <dt>Proveedor / pagador</dt><dd>{{ $movimiento->proveedor?->nombre ?? '—' }} @if ($movimiento->proveedor?->nif)<span class="text-muted">({{ $movimiento->proveedor->nif }})</span>@endif</dd>
                        <dt>Nº de factura</dt><dd>{{ $movimiento->numero_factura ?: '—' }}</dd>
                        @if ($movimiento->con_iva)
                            <dt>Desglose</dt>
                            <dd>
                                Base @euros($movimiento->base_imponible) + IVA {{ rtrim(rtrim((string) $movimiento->iva_porcentaje, '0'), '.') }}% (@euros($movimiento->iva_importe))
                            </dd>
                        @endif
                        @if ($movimiento->observaciones)
                            <dt>Observaciones</dt><dd style="white-space: pre-line">{{ $movimiento->observaciones }}</dd>
                        @endif
                        <dt>Registrado por</dt><dd class="mb-0">{{ $movimiento->autor?->name ?? '—' }} · {{ $movimiento->created_at?->format('d/m/Y H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header fw-semibold d-flex justify-content-between">
                    <span><i class="bi bi-paperclip me-1"></i> Factura</span>
                    @if ($movimiento->factura_ruta)
                        <a href="{{ route('tesoreria.movimientos.factura', $movimiento->id) }}" target="_blank" class="small"><i class="bi bi-box-arrow-up-right me-1"></i>Abrir</a>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if (! $movimiento->factura_ruta)
                        <div class="text-center text-muted py-5"><i class="bi bi-file-earmark-x fs-1 d-block mb-2"></i>Sin factura adjunta.</div>
                    @elseif (str_ends_with(strtolower((string) $movimiento->factura_nombre), '.pdf'))
                        <iframe src="{{ route('tesoreria.movimientos.factura', $movimiento->id) }}" title="Factura" class="w-100 border-0" style="min-height: 640px"></iframe>
                    @else
                        <img src="{{ route('tesoreria.movimientos.factura', $movimiento->id) }}" alt="Factura" class="img-fluid d-block mx-auto">
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
