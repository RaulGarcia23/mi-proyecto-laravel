@extends('layouts.publico')

@section('titulo', $titulo)

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-0">{{ $titulo }}</h1>
        </div>
    </header>

    <section class="container py-5" style="max-width: 860px">
        <div class="web-texto web-legal">
            @if ($texto)
                {{ \App\Support\Texto::markdown($texto) }}
            @else
                @include($modelo, ['textos' => $textos])
            @endif
        </div>
    </section>
@endsection
