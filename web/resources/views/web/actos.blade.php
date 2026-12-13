@extends('layouts.publico')

@section('titulo', 'Próximos actos')

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Próximos actos</h1>
            <p class="mb-0 opacity-75">Cultos, salidas procesionales, convivencias y demás actos de la Hermandad</p>
            <a href="{{ preg_replace('#^https?://#', 'webcal://', route('web.actos.ics')) }}" class="web-pastilla web-pastilla-sm mt-3"><i class="bi bi-calendar-plus me-1"></i> Añadir a mi calendario</a>
        </div>
    </header>

    <section class="container py-5">
        <div class="card mx-auto" style="max-width: 820px">
            <div class="card-body d-flex flex-column gap-4">
                @forelse ($actos as $acto)
                    @include('web.partials.acto', ['acto' => $acto, 'conDescripcion' => true])
                @empty
                    <p class="text-muted mb-0">No hay actos programados próximamente.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
