@php
    $asistentes = $reunion->asistentes;
    $total = $asistentes->count();
    $articulo = $reunion->esCabildo() ? 'el' : 'la';
    $hueco = '______';
@endphp

@include('pdf._membrete')

@if ($reunion->estado_acta !== 'aprobada')
    <div class="aviso">{{ $reunion->estado_acta === 'borrador' ? 'Borrador · sin validez hasta su aprobación' : 'Pendiente de aprobación' }}</div>
@endif

<h1>ACTA{{ $reunion->numero_acta ? ' Nº '.$reunion->numero_acta : '' }}</h1>
<p class="subtitulo">{{ ucfirst($reunion->denominacion()) }} · {{ $reunion->fecha->translatedFormat('j \d\e F \d\e Y') }} · Año cofrade {{ $reunion->anioCofrade->nombre }}</p>

<p>
    En {{ config('resucitado.localidad') }}, siendo las {{ $reunion->hora('hora_inicio') ?? $hueco }} horas del día
    {{ $reunion->fecha->translatedFormat('j \d\e F \d\e Y') }}, se reúnen{{ $reunion->lugar ? ' en '.$reunion->lugar : '' }}{{ $reunion->convocatoria_celebrada ? ', en '.$reunion->convocatoria_celebrada.' convocatoria' : '' }},
    @if ($total > 0)
        {{ $total }} {{ $total === 1 ? 'hermano/a, cuyo nombre figura' : 'hermanos y hermanas, cuyos nombres figuran' }} en la relación que se acompaña,
    @else
        los hermanos y hermanas asistentes,
    @endif
    bajo la presidencia de {{ $firmantes['preside'] ?? $hueco }} y actuando como secretario/a {{ $firmantes['secretario'] ?? $hueco }},
    para celebrar {{ $articulo }} {{ $reunion->denominacion() }}@if ($reunion->puntos->isNotEmpty()), con el siguiente orden del día:@else.@endif
</p>

@if ($reunion->puntos->isNotEmpty())
    <ol class="orden">
        @foreach ($reunion->puntos as $punto)
            <li>{{ $punto->titulo }}</li>
        @endforeach
    </ol>

    <h2>Desarrollo de la sesión</h2>
    @foreach ($reunion->puntos as $punto)
        <h3>{{ $punto->orden }}. {{ $punto->titulo }}</h3>
        @if ($punto->desarrollo)
            <div class="texto">{{ $punto->desarrollo }}</div>
        @endif
        @if ($punto->acuerdo)
            <div class="acuerdo"><strong>Acuerdo:</strong> <span class="texto">{{ $punto->acuerdo }}</span></div>
        @endif
    @endforeach
@endif

<p style="margin-top: 14px">
    Y no habiendo más asuntos que tratar, se levanta la sesión siendo las {{ $reunion->hora('hora_fin') ?? $hueco }} horas
    del día de la fecha, de todo lo cual, como secretario/a, doy fe.
</p>

@include('pdf._firmas', ['firmantes' => $firmantes])

@if ($reunion->actaAprobada() && $reunion->fecha_aprobacion)
    <p class="aprobacion">Acta aprobada en sesión de fecha {{ $reunion->fecha_aprobacion->translatedFormat('j \d\e F \d\e Y') }}.</p>
@endif

@if ($total > 0)
    <h2 style="margin-top: 26px">Relación de asistentes ({{ $total }})</h2>
    <table class="asistentes">
        @foreach ($asistentes->chunk(2) as $fila)
            <tr>
                @foreach ($fila as $hermano)
                    <td>{{ $hermano->numero }} · {{ $hermano->nombre_listado }}</td>
                @endforeach
                @if ($fila->count() === 1)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>
@endif
