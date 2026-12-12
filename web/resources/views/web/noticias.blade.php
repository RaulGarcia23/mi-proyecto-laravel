@extends('layouts.publico')

@section('titulo', 'Noticias')

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Noticias</h1>
            <p class="mb-0 opacity-75">La actualidad de la Hermandad</p>
        </div>
    </header>

    <section class="container py-5">
        <div class="row g-4">
            @forelse ($noticias as $noticia)
                <div class="col-md-6 col-lg-4">
                    @include('web.partials.noticia', ['noticia' => $noticia])
                </div>
            @empty
                <div class="col-12"><p class="text-muted">Todavía no hay noticias publicadas.</p></div>
            @endforelse
        </div>
        <div class="mt-4">{{ $noticias->links() }}</div>
    </section>
@endsection
