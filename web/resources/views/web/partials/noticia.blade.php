<a href="{{ route('web.noticia', $noticia->slug) }}" class="card h-100 web-tarjeta text-body">
    @if ($noticia->imagen)
        <img src="{{ route('web.imagen.noticia', $noticia->id) }}" alt="" class="card-img-top web-tarjeta-imagen" loading="lazy">
    @else
        <div class="web-tarjeta-imagen web-sin-imagen card-img-top"><img src="{{ asset('img/escudo.jpg') }}" alt="" width="90" height="90"></div>
    @endif
    <div class="card-body">
        <div class="small text-muted mb-1">
            {{ $noticia->publicada_en?->translatedFormat('j \d\e F \d\e Y') }}
            @if ($noticia->destacada)<span class="badge text-bg-warning ms-1">Destacada</span>@endif
        </div>
        <h3 class="h5 card-title">{{ $noticia->titulo }}</h3>
        <p class="card-text small text-muted mb-0">{{ $noticia->entradilla(160) }}</p>
    </div>
</a>
