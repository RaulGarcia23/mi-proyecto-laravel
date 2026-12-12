@php
    $titular = config('resucitado.nombre_oficial');
    $cif = config('resucitado.cif');
    $sede = $textos['web_sede'] ?? null;
    $correo = $textos['web_email'] ?? null;
@endphp
<div class="alert alert-warning small">Texto modelo. La hermandad debe revisarlo y adaptarlo antes de darlo por definitivo.</div>

<h2>1. Titular de la web</h2>
<ul>
    <li><strong>Denominación:</strong> {{ $titular }}</li>
    @if ($cif)<li><strong>CIF:</strong> {{ $cif }}</li>@endif
    <li><strong>Domicilio:</strong> {{ $sede ?: config('resucitado.localidad') }}</li>
    @if ($correo)<li><strong>Correo electrónico:</strong> <a href="mailto:{{ $correo }}">{{ $correo }}</a></li>@endif
</ul>

<h2>2. Objeto</h2>
<p>Esta web da a conocer la vida de la hermandad, sus cultos, actos y patrimonio, y ofrece a sus hermanos una zona privada para gestionar sus datos y su papeleta de sitio.</p>

<h2>3. Propiedad intelectual</h2>
<p>Los textos, fotografías, escudo y demás contenidos pertenecen a la hermandad o a sus autores. No pueden reproducirse con fines comerciales sin autorización.</p>

<h2>4. Responsabilidad</h2>
<p>La hermandad procura que la información sea correcta y esté actualizada, pero no se responsabiliza de los errores u omisiones ni del contenido de las webs externas a las que se enlace.</p>

<h2>5. Zona de hermanos</h2>
<p>El acceso es personal. Cada hermano debe custodiar su contraseña y avisar a la secretaría si sospecha que alguien la conoce.</p>

<h2>6. Legislación</h2>
<p>Esta web se rige por la legislación española. Los datos personales se tratan según la <a href="{{ route('web.privacidad') }}">política de privacidad</a>.</p>
