@extends('layouts.app')

@section('titulo', 'Textos de la web')
@section('migas', 'Web pública')

@section('acciones')
    <a href="{{ route('web.inicio') }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-globe2 me-1"></i> Ver la web</a>
@endsection

@section('contenido')
    @php
        $largos = ['web_bienvenida' => 4, 'web_historia' => 12, 'web_sede' => 2, 'web_horario' => 2, 'web_colaborar' => 6, 'web_privacidad' => 14, 'web_aviso_legal' => 10];
    @endphp
    <form method="post" action="{{ route('contenido.textos.guardar') }}" class="card" style="max-width: 960px">
        @csrf
        @method('put')
        <div class="card-body row g-3">
            @foreach (\App\Services\AjusteService::TEXTOS_WEB as $clave => $etiqueta)
                <div class="{{ isset($largos[$clave]) ? 'col-12' : 'col-md-6' }}">
                    <label class="form-label" for="{{ $clave }}">{{ $etiqueta }}</label>
                    @if (isset($largos[$clave]))
                        <textarea class="form-control @error($clave) is-invalid @enderror" id="{{ $clave }}" name="{{ $clave }}" rows="{{ $largos[$clave] }}">{{ old($clave, $textos[$clave]) }}</textarea>
                    @else
                        <input class="form-control @error($clave) is-invalid @enderror" id="{{ $clave }}" name="{{ $clave }}" type="{{ in_array($clave, ['web_instagram', 'web_facebook'], true) ? 'url' : ($clave === 'web_email' ? 'email' : 'text') }}" value="{{ old($clave, $textos[$clave]) }}" @if (in_array($clave, ['web_instagram', 'web_facebook'], true)) placeholder="https://…" @endif>
                    @endif
                    @error($clave)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (in_array($clave, ['web_privacidad', 'web_aviso_legal'], true))
                        <div class="form-text">Si lo dejas vacío se muestra un texto modelo con los datos de la hermandad (<a href="{{ route($clave === 'web_privacidad' ? 'web.privacidad' : 'web.aviso-legal') }}" target="_blank">ver</a>). Revísalo con vuestro asesor. Admite <strong>**negrita**</strong>, títulos con <code>## </code> y listas con <code>- </code>.</div>
                    @elseif ($clave === 'web_colaborar')
                        <div class="form-text">Se muestra en la página <a href="{{ route('web.colabora') }}" target="_blank">Colabora</a> junto al Bizum y el IBAN. Admite <strong>**negrita**</strong> y listas con <code>- </code>.</div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="card-footer bg-body">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
        </div>
    </form>
    <p class="small text-muted mt-3">
        Los próximos actos de la web salen de la <a href="{{ route('agenda.index') }}">agenda</a> (los marcados como públicos) y el patrimonio, del <a href="{{ route('enseres.index') }}">inventario de enseres</a> (los marcados para mostrarse en la web).
    </p>
@endsection
