@extends('pdf.layout')

@section('titulo', 'Datos personales · hermano nº '.$hermano->numero)
@section('subtitulo', 'Informe para el ejercicio del derecho de acceso (art. 15 RGPD)')

@push('estilos')
    @include('pdf._ficha-estilos')
@endpush

@section('contenido')
    <p class="muted" style="margin-bottom: 8px">
        {{ config('resucitado.nombre_oficial') }} trata estos datos para la gestión de la hermandad (censo, cuotas, cultos y estación de penitencia).
        No se ceden a terceros salvo al banco para el cobro de cuotas domiciliadas. Puede solicitar su rectificación o supresión a la secretaría.
    </p>

    @include('pdf._ficha-hermano', ['hermano' => $hermano])

    <h2>Consentimientos</h2>
    <table class="ficha">
        <tr><td class="etq">Cláusula de datos firmada</td><td>{{ $hermano->consentimiento_fecha?->format('d/m/Y') ?? 'No consta' }}</td></tr>
        <tr><td class="etq">Fotos y vídeos</td><td>{{ $hermano->consentimiento_imagen ? 'Autorizado' : 'No autorizado' }}</td></tr>
        <tr><td class="etq">Comunicaciones</td><td>{{ $hermano->consentimiento_comunicaciones ? 'Autorizado' : 'No autorizado' }}</td></tr>
        @if ($hermano->costalero)
            <tr><td class="etq">Datos de costalero</td><td>{{ $hermano->altura_cm ? $hermano->altura_cm.' cm' : '' }} {{ $hermano->trabajadera ? '· trabajadera '.$hermano->trabajadera : '' }}</td></tr>
        @endif
    </table>

    @if ($hermano->cargosJunta->isNotEmpty())
        <h2>Cargos en la junta</h2>
        <table>
            @foreach ($hermano->cargosJunta as $cargo)
                <tr><td>{{ $cargo->anioCofrade->nombre }}</td><td>{{ $cargo->cargo->nombre }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Recibos de cuota ({{ $recibos->count() }})</h2>
    <table>
        <thead><tr><th>Recibo</th><th>Año</th><th class="derecha">Importe</th><th>Forma de pago</th><th>Estado</th></tr></thead>
        <tbody>
        @forelse ($recibos as $recibo)
            <tr><td>{{ $recibo->numero }}</td><td>{{ $recibo->anioCofrade->nombre }}</td><td class="derecha">@euros($recibo->importe)</td><td>{{ $recibo->formaPagoNombre() }}</td><td>{{ $recibo->estadoNombre() }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">Sin recibos registrados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Papeletas de sitio ({{ $papeletas->count() }})</h2>
    <table>
        @forelse ($papeletas as $papeleta)
            <tr><td>{{ $papeleta->estacion->anioCofrade->nombre }}</td><td>{{ $papeleta->sitio->nombre }}{{ $papeleta->trono ? ' · '.$papeleta->trono->nombre : '' }}</td><td class="derecha">@euros($papeleta->importe)</td></tr>
        @empty
            <tr><td class="muted">Sin papeletas.</td></tr>
        @endforelse
    </table>

    <h2>Asistencia a reuniones ({{ $reuniones->count() }})</h2>
    <table>
        @forelse ($reuniones as $reunion)
            <tr><td style="width: 20%">{{ $reunion->fecha->format('d/m/Y') }}</td><td>{{ $reunion->titulo }}</td></tr>
        @empty
            <tr><td class="muted">Sin asistencias registradas.</td></tr>
        @endforelse
    </table>

    @if ($talonarios->isNotEmpty())
        <h2>Lotería</h2>
        <table>
            @foreach ($talonarios as $talonario)
                <tr><td>{{ $talonario->sorteo->nombre }}</td><td>Talonario {{ $talonario->numero }}</td><td class="derecha">@euros($talonario->liquidado)</td></tr>
            @endforeach
        </table>
    @endif

    @if ($tunicas->isNotEmpty())
        <h2>Túnicas prestadas</h2>
        <table>
            @foreach ($tunicas as $prestamo)
                <tr><td>{{ $prestamo->anioCofrade->nombre }}</td><td>{{ $prestamo->tunica->codigo }} (talla {{ $prestamo->tunica->talla }})</td><td>{{ $prestamo->fecha_devolucion ? 'Devuelta el '.$prestamo->fecha_devolucion->format('d/m/Y') : 'Sin devolver' }}</td></tr>
            @endforeach
        </table>
    @endif

    @if ($donativos->isNotEmpty())
        <h2>Donativos</h2>
        <table>
            @foreach ($donativos as $donativo)
                <tr><td>{{ $donativo->fecha->format('d/m/Y') }}</td><td>{{ $donativo->concepto }}{{ $donativo->anonimo ? ' (anónimo)' : '' }}</td><td class="derecha">{{ $donativo->importe === null ? '' : \App\Support\Moneda::formatear($donativo->importe) }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Registro de cambios en la ficha ({{ $historial->count() }})</h2>
    <table>
        @forelse ($historial as $cambio)
            <tr><td style="width: 22%">{{ $cambio->created_at?->format('d/m/Y H:i') }}</td><td>{{ $cambio->description }}</td><td>{{ $cambio->causer?->getAttribute('name') }}</td></tr>
        @empty
            <tr><td class="muted">Sin cambios registrados.</td></tr>
        @endforelse
    </table>
@endsection
