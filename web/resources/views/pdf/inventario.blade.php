@extends('pdf.layout')

@section('titulo', 'Inventario de enseres')
@section('subtitulo', $enseres->count().' enseres · valor estimado '.\App\Support\Moneda::formatear($enseres->sum(fn ($e) => (float) $e->valor * $e->cantidad)))

@section('contenido')
    <table>
        <thead><tr><th>Código</th><th>Enser</th><th>Categoría</th><th>Ubicación</th><th>Estado</th><th class="centro">Cant.</th><th class="derecha">Valor</th><th>Observaciones</th></tr></thead>
        <tbody>
        @foreach ($enseres as $enser)
            <tr>
                <td>{{ $enser->codigo }}</td>
                <td><strong>{{ $enser->nombre }}</strong>@if ($enser->descripcion)<br><span class="muted">{{ \Illuminate\Support\Str::limit($enser->descripcion, 140) }}</span>@endif</td>
                <td>{{ $enser->categoria }}</td>
                <td>{{ $enser->ubicacion }}</td>
                <td>{{ $enser->estadoNombre() }}</td>
                <td class="centro">{{ $enser->cantidad }}</td>
                <td class="derecha">{{ $enser->valor !== null ? \App\Support\Moneda::formatear((float) $enser->valor * $enser->cantidad) : '' }}</td>
                <td>{{ $enser->prestamoActivo ? 'Prestado a '.$enser->prestamoActivo->prestado_a : '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
