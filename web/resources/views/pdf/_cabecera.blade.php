<table class="cabecera">
    <tr>
        <td class="escudo"><img src="{{ public_path('img/escudo-pdf.jpg') }}" alt=""></td>
        <td>
            <div class="hermandad">{{ config('resucitado.nombre') }}</div>
            <h1>{!! $titulo !!}</h1>
            <div class="meta">{!! $subtitulo !!} · Generado el {{ now()->format('d/m/Y H:i') }}</div>
        </td>
    </tr>
</table>
