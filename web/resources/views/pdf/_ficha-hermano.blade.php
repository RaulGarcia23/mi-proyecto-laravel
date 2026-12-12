<h2>Datos personales</h2>
<table class="ficha">
    <tr><td class="etq">Nombre</td><td>{{ $hermano->nombre_completo }}</td></tr>
    <tr><td class="etq">DNI / NIE</td><td>{{ $hermano->dni }}</td></tr>
    <tr><td class="etq">Fecha de nacimiento</td><td>{{ $hermano->fecha_nacimiento ? $hermano->fecha_nacimiento->format('d/m/Y').' ('.$hermano->edad.' años)' : 'Desconocida' }}</td></tr>
    <tr><td class="etq">Sexo</td><td>{{ $hermano->sexo_nombre }}</td></tr>
    <tr><td class="etq">Domicilio</td><td>{{ $hermano->domicilio }}, {{ $hermano->direccion_completa }}</td></tr>
    <tr><td class="etq">Teléfono</td><td>{{ $hermano->telefono }}</td></tr>
    <tr><td class="etq">Correo electrónico</td><td>{{ $hermano->email }}</td></tr>
    <tr><td class="etq">Cabeza de familia</td><td>{{ $hermano->cabeza_familia }}</td></tr>
</table>

<h2>Hermandad</h2>
<table class="ficha">
    <tr><td class="etq">Año cofrade de alta</td><td>{{ $hermano->anioAlta?->nombre }} {{ $hermano->fecha_alta ? '('.$hermano->fecha_alta->format('d/m/Y').')' : '' }}</td></tr>
    <tr><td class="etq">Costalero</td><td>{{ $hermano->costalero ? 'Sí · '.$hermano->trono?->nombre : 'No' }}</td></tr>
    @if ($hermano->baja)
        <tr><td class="etq">Baja</td><td>{{ $hermano->fecha_baja?->format('d/m/Y') }} · {{ $hermano->causaBaja?->nombre }}</td></tr>
    @endif
</table>

<h2>Datos de pago</h2>
<table class="ficha">
    <tr><td class="etq">Domicilio de pago</td><td>{{ $hermano->entidadPago?->descripcion }}</td></tr>
    <tr><td class="etq">IBAN</td><td>{{ \App\Support\Iban::formatear($hermano->iban) }}</td></tr>
    <tr><td class="etq">BIC</td><td>{{ $hermano->bic }}</td></tr>
    <tr><td class="etq">DNI titular</td><td>{{ $hermano->titular_dni }}</td></tr>
    @if ($hermano->titular_nombre)
        <tr><td class="etq">Titular de la cuenta</td><td>{{ $hermano->titular_nombre }}</td></tr>
    @endif
    @if ($hermano->fecha_mandato)
        <tr><td class="etq">Orden de domiciliación</td><td>{{ $hermano->fecha_mandato->format('d/m/Y') }}</td></tr>
    @endif
</table>

@if ($hermano->observaciones)
    <h2>Observaciones</h2>
    <p style="white-space: pre-line">{{ $hermano->observaciones }}</p>
@endif
