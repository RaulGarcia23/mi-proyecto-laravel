@extends('pdf.layout')

@section('titulo', 'Cuadrante de costaleros')
@section('subtitulo', 'Año cofrade '.$anio->nombre)

@section('contenido')
    @foreach ($cuadrante as $paso => $datos)
        <h3 style="color: #861117; margin: 12px 0 6px; font-size: 12pt">{{ $paso }} · {{ $datos['costaleros']->count() }} costaleros</h3>
        <table style="margin-bottom: 10px">
            <thead><tr><th>Trab.</th><th>Hermano</th><th class="derecha">Altura</th><th>Puesto</th><th>Teléfono</th><th class="centro">Ensayos</th></tr></thead>
            <tbody>
            @foreach ($datos['trabajaderas'] as $trabajadera => $costaleros)
                @foreach ($costaleros as $costalero)
                    <tr>
                        <td>{{ $loop->first ? $trabajadera : '' }}</td>
                        <td>{{ $costalero->nombre_listado }}</td>
                        <td class="derecha">{{ $costalero->altura_cm ? $costalero->altura_cm.' cm' : '' }}</td>
                        <td>{{ \App\Models\Hermano::PUESTOS_COSTALERO[$costalero->puesto_costalero] ?? '' }}</td>
                        <td>{{ $costalero->telefono }}</td>
                        <td class="centro">{{ $asistencias[$costalero->id] ?? 0 }}</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    @endforeach
@endsection
