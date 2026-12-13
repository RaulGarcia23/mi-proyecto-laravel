@extends('layouts.portal')

@section('titulo', 'Avisos')

@section('pagina')
    @forelse ($comunicados as $comunicado)
        <div @class(['card mb-3', 'border-danger' => $comunicado->importante])>
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">@if ($comunicado->importante)<i class="bi bi-exclamation-circle-fill text-danger me-1"></i>@endif{{ $comunicado->titulo }}</span>
                <span class="small text-muted">{{ $comunicado->visible_desde->translatedFormat('j \d\e F \d\e Y') }}</span>
            </div>
            <div class="card-body web-texto">{{ \App\Support\Texto::markdown($comunicado->texto) }}</div>
        </div>
    @empty
        <div class="card">
            <div class="card-body text-center text-muted py-5"><i class="bi bi-megaphone fs-3 d-block mb-2"></i>Ahora mismo no hay avisos.</div>
        </div>
    @endforelse
@endsection
