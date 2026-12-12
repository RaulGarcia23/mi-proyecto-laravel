@php
    $responsable = config('resucitado.nombre_oficial');
    $cif = config('resucitado.cif');
    $sede = $textos['web_sede'] ?? null;
    $correo = $textos['web_email'] ?? null;
@endphp
<div class="alert alert-warning small">Texto modelo. La hermandad debe revisarlo y adaptarlo antes de darlo por definitivo.</div>

<h2>1. Responsable del tratamiento</h2>
<p>
    {{ $responsable }}{{ $cif ? ', con CIF '.$cif : '' }}{{ $sede ? ', y domicilio en '.$sede : '' }}, {{ config('resucitado.localidad') }}.
    @if ($correo) Contacto: <a href="mailto:{{ $correo }}">{{ $correo }}</a>.@endif
</p>

<h2>2. Qué datos tratamos y para qué</h2>
<ul>
    <li><strong>Gestión de los hermanos:</strong> alta, censo, cuotas y su cobro, papeletas de sitio, cultos, cabildos y demás actividad propia de la hermandad.</li>
    <li><strong>Zona de hermanos de esta web:</strong> identificarte con tu correo electrónico para que consultes y actualices tus datos y solicites la papeleta de sitio. Si entras con Google o Microsoft, solo recibimos tu correo y tu nombre.</li>
    <li><strong>Solicitudes de alta</strong> enviadas desde el formulario «Hazte hermano».</li>
    <li><strong>Comunicaciones</strong> sobre cultos, convocatorias y avisos, solo si nos has dado tu consentimiento.</li>
    <li><strong>Uso de tu imagen</strong> en fotografías y publicaciones de la hermandad, solo si nos has dado tu consentimiento.</li>
</ul>

<h2>3. Legitimación</h2>
<p>
    La pertenencia a la hermandad y la relación que mantienes con ella como hermano (artículos 6.1.b y 9.2.d del Reglamento General de Protección de Datos),
    el cumplimiento de obligaciones legales y tu consentimiento para las comunicaciones y el uso de la imagen, que puedes retirar en cualquier momento
    desde la zona de hermanos o escribiéndonos.
</p>

<h2>4. Conservación</h2>
<p>Mientras seas hermano y, después, durante los plazos que exija la ley o el derecho canónico. Los datos de quien causa baja se anonimizan pasado ese tiempo.</p>

<h2>5. Destinatarios</h2>
<p>
    No cedemos tus datos a terceros salvo obligación legal, a la entidad bancaria para cobrar las cuotas domiciliadas y a la autoridad eclesiástica cuando proceda.
    Los proveedores que nos prestan el alojamiento de la web y el envío de correo tratan los datos solo por cuenta de la hermandad.
</p>

<h2>6. Menores de edad</h2>
<p>Los datos de los menores de 14 años nos los facilitan y autorizan sus padres o tutores.</p>

<h2>7. Tus derechos</h2>
<p>
    Puedes pedir el acceso, la rectificación, la supresión, la oposición, la limitación del tratamiento y la portabilidad de tus datos
    @if ($correo) escribiendo a <a href="mailto:{{ $correo }}">{{ $correo }}</a> @else en la secretaría de la hermandad @endif.
    Si consideras que no los hemos atendido correctamente, puedes reclamar ante la Agencia Española de Protección de Datos (<a href="https://www.aepd.es" target="_blank" rel="noopener noreferrer">www.aepd.es</a>).
</p>

<h2>8. Cookies</h2>
<p>Esta web solo usa las cookies técnicas imprescindibles para mantener la sesión iniciada y proteger los formularios. No usamos cookies de publicidad ni de analítica.</p>
