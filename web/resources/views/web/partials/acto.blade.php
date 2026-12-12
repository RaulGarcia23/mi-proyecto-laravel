<div class="web-acto d-flex gap-3">
    <div class="fecha-agenda border-primary flex-shrink-0">
        <span class="dia">{{ $acto['inicio']->format('j') }}</span>
        <span class="mes">{{ $acto['inicio']->translatedFormat('M') }}</span>
    </div>
    <div class="min-w-0">
        <div class="small text-uppercase text-primary fw-semibold">{{ $acto['tipo'] }}</div>
        <div class="fw-semibold">{{ $acto['titulo'] }}</div>
        <div class="small text-muted">
            {{ ucfirst($acto['inicio']->translatedFormat('l j \d\e F')) }}@if ($acto['fin'] && ! $acto['fin']->isSameDay($acto['inicio'])) al {{ $acto['fin']->translatedFormat('j \d\e F') }}@endif
            @unless ($acto['todo_el_dia']) · {{ $acto['inicio']->format('H:i') }} h @endunless
            @if ($acto['lugar']) · {{ $acto['lugar'] }} @endif
        </div>
        @if (($conDescripcion ?? false) && $acto['descripcion'])
            <p class="small mb-0 mt-1">{{ $acto['descripcion'] }}</p>
        @endif
    </div>
</div>
