@extends('layouts.app')

@section('titulo', 'Remesas SEPA')

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="anio_cofrade_id" class="form-select" data-autoenviar aria-label="Año cofrade">
            <option value="">Todos los años</option>
            @foreach ($anios as $a)
                <option value="{{ $a->id }}" @selected($anioId === $a->id)>{{ $a->nombre }}</option>
            @endforeach
        </select>
    </form>
    @can('cuotas.editar')
        <a href="{{ route('cuotas.remesas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nueva remesa</a>
    @endcan
@endsection

@section('contenido')
    <div class="alert alert-info d-flex gap-3 align-items-start">
        <i class="bi bi-info-circle fs-4"></i>
        <div>
            <strong>Cómo funciona.</strong> 1) Crea la remesa con los recibos domiciliados pendientes. 2) Descarga el fichero XML y súbelo en la banca online (apartado de «Adeudos directos SEPA» o «Remesas»).
            3) Cuando el banco abone el dinero, marca la remesa como cobrada. 4) Si algún hermano devuelve el recibo, regístralo en <a href="{{ route('cuotas.cobro', ['estado' => 'cobrado']) }}">Cobro de cuotas</a>.
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-3">Referencia</th><th>Concepto</th><th>Fecha de cobro</th><th>Cuenta</th><th class="text-center">Recibos</th><th class="text-end">Importe</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse ($remesas as $remesa)
                    <tr>
                        <td class="ps-3 fw-semibold font-monospace"><a href="{{ route('cuotas.remesas.show', $remesa->id) }}" class="text-body">{{ $remesa->referencia }}</a></td>
                        <td>{{ $remesa->concepto }}<div class="small text-muted">{{ $remesa->anioCofrade->nombre }}</div></td>
                        <td>{{ $remesa->fecha_cobro->format('d/m/Y') }}</td>
                        <td class="small">{{ $remesa->cuenta->nombre }}</td>
                        <td class="text-center"><span class="badge text-bg-primary">{{ $remesa->getAttribute('recibos_count') }}</span></td>
                        <td class="text-end fw-semibold">@euros($remesa->getAttribute('recibos_sum_importe') ?? 0)</td>
                        <td><span class="badge text-bg-{{ $remesa->cobrada() ? 'success' : 'warning' }}">{{ \App\Models\Remesa::ESTADOS[$remesa->estado] ?? $remesa->estado }}</span></td>
                        <td class="text-end pe-3"><a href="{{ route('cuotas.remesas.show', $remesa->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-bank fs-3 d-block mb-2"></i>Todavía no hay remesas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
