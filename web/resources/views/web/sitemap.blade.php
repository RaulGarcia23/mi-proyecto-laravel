{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($paginas as $ruta => $frecuencia)
    <url>
        <loc>{{ route($ruta) }}</loc>
        <changefreq>{{ $frecuencia }}</changefreq>
        <priority>{{ $ruta === 'web.inicio' ? '1.0' : '0.7' }}</priority>
    </url>
@endforeach
@foreach ($noticias as $noticia)
    <url>
        <loc>{{ route('web.noticia', $noticia->slug) }}</loc>
        <lastmod>{{ ($noticia->updated_at ?? $noticia->publicada_en)?->toAtomString() }}</lastmod>
        <priority>0.6</priority>
    </url>
@endforeach
</urlset>
