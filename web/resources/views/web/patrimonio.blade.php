@extends('layouts.publico')

@section('titulo', 'Patrimonio')

@section('contenido')
    <header class="web-cabecera">
        <div class="container">
            <h1 class="mb-1">Patrimonio</h1>
            <p class="mb-0 opacity-75">Enseres, orfebrería, bordados y demás bienes de la Hermandad</p>
        </div>
    </header>

    <section class="container py-5">
        @forelse ($enseres as $categoria => $grupo)
            <h2 class="web-titulo-seccion {{ $loop->first ? '' : 'mt-5' }}">{{ $categoria }}</h2>
            <div class="row g-4">
                @foreach ($grupo as $enser)
                    <div class="col-sm-6 col-lg-4">
                        <div class="card h-100 web-tarjeta">
                            @if ($enser->foto)
                                <img src="{{ route('web.imagen.patrimonio', $enser->id) }}" alt="{{ $enser->nombre }}" class="card-img-top web-tarjeta-imagen" loading="lazy">
                            @endif
                            <div class="card-body">
                                <h3 class="h5">{{ $enser->nombre }}</h3>
                                @if ($enser->descripcion)
                                    <p class="small text-muted mb-2">{{ $enser->descripcion }}</p>
                                @endif
                                @if ($enser->procedencia || $enser->fecha_adquisicion)
                                    <p class="small mb-0">
                                        @if ($enser->procedencia){{ $enser->procedencia }}@endif
                                        @if ($enser->procedencia && $enser->fecha_adquisicion) · @endif
                                        @if ($enser->fecha_adquisicion){{ $enser->fecha_adquisicion->format('Y') }}@endif
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="text-muted">Muy pronto podrás ver aquí el patrimonio de la Hermandad.</p>
        @endforelse
    </section>
@endsection
