@extends('layouts.app')

@section('titulo', 'Recibos agrupados por familias')
@section('migas')
    <a href="{{ route('cuotas.index', ['anio_cofrade_id' => $anio->id]) }}">Cuotas</a> / {{ $anio->nombre }} · {{ $familias->count() }} familias
@endsection

@section('acciones')
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Imprimir</button>
    <a href="{{ route('cuotas.familias', ['anio_cofrade_id' => $anio->id, 'formato' => 'pdf']) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
    <a href="{{ route('cuotas.familias', ['anio_cofrade_id' => $anio->id, 'formato' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
@endsection

@section('contenido')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th class="ps-3">Nº</th><th>Hermano</th><th class="text-center">Edad</th><th>Domicilio de pago</th><th class="text-end pe-3">Cuota</th></tr></thead>
                <tbody>
                @foreach ($familias as $familia)
                    <tr class="fila-grupo">
                        <td colspan="4" class="ps-3">{{ $familia['familia'] }} <span class="text-muted fw-normal">· {{ $familia['domicilio'] }}</span></td>
                        <td class="text-end pe-3">{{ number_format($familia['total'], 2, ',', '.') }} €</td>
                    </tr>
                    @foreach ($familia['miembros'] as $recibo)
                        <tr>
                            <td class="ps-3">{{ $recibo->hermano->numero }}</td>
                            <td>{{ $recibo->hermano->nombre_listado }}</td>
                            <td class="text-center">{{ $recibo->hermano->edad }}</td>
                            <td class="small">{{ $recibo->hermano->entidadPago?->descripcion }}</td>
                            <td class="text-end pe-3">{{ number_format($recibo->importe, 2, ',', '.') }} €</td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
                <tfoot class="fw-bold table-group-divider">
                <tr><td colspan="4" class="ps-3">Total</td><td class="text-end pe-3">{{ number_format($familias->sum('total'), 2, ',', '.') }} €</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
