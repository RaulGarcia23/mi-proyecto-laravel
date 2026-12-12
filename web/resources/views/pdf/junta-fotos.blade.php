@extends('pdf.oficial')

@section('titulo', 'Junta directiva '.$anio->nombre)

@push('estilos')
    <style>
        .rejilla { width: 100%; border-collapse: separate; border-spacing: 8px 10px; margin: 0 -8px; }
        .miembro { width: 25%; text-align: center; vertical-align: top; border: 1px solid #e6e1dc; border-top: 3px solid #861117; padding: 8px 4px 8px; page-break-inside: avoid; }
        .foto { width: 28mm; height: 35mm; margin: 0 auto 6px; overflow: hidden; border: 1px solid #ddd; background: #f6f3ef; }
        .foto img { width: 28mm; }
        .iniciales { padding-top: 11mm; line-height: 1; font-family: "DejaVu Sans", sans-serif; font-size: 24pt; color: #c9bfb4; }
        .cargo { font-family: "DejaVu Sans", sans-serif; font-size: 6.5pt; color: #861117; text-transform: uppercase; letter-spacing: .3px; font-weight: bold; margin-bottom: 3px; }
        .nombre { font-size: 8.5pt; line-height: 1.25; }
        .numero { font-family: "DejaVu Sans", sans-serif; font-size: 7pt; color: #888; margin-top: 2px; }
    </style>
@endpush

@section('contenido')
    @include('pdf._membrete')
    <h1>JUNTA DIRECTIVA</h1>
    <p class="subtitulo">Año cofrade {{ $anio->nombre }}</p>

    @if ($miembros->isEmpty())
        <p class="centro muted">Sin junta registrada.</p>
    @else
        <table class="rejilla">
            @foreach ($miembros->chunk(4) as $fila)
                <tr>
                    @foreach ($fila as $miembro)
                        <td class="miembro">
                            <div class="foto">
                                @if ($fotos[$miembro->id] ?? null)
                                    <img src="{{ $fotos[$miembro->id] }}" alt="">
                                @else
                                    <div class="iniciales">{{ $miembro->iniciales }}</div>
                                @endif
                            </div>
                            <div class="cargo">{{ $miembro->cargo->nombre }}</div>
                            <div class="nombre">{!! $miembro->nombre_mostrado !== '' ? e($miembro->nombre_mostrado) : '<span class="muted">Vacante</span>' !!}</div>
                            @if ($miembro->hermano)
                                <div class="numero">Hermano nº {{ $miembro->hermano->numero }}</div>
                            @endif
                        </td>
                    @endforeach
                    @for ($i = $fila->count(); $i < 4; $i++)
                        <td></td>
                    @endfor
                </tr>
            @endforeach
        </table>
    @endif
@endsection
