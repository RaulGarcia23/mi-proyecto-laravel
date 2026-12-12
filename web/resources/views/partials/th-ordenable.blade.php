<a href="{{ request()->fullUrlWithQuery(['orden' => $orden, 'page' => null]) }}" @class(['th-ordenable', 'activa' => ($filtro->orden ?? null) === $orden])>
    {{ $texto }}
    @if (($filtro->orden ?? null) === $orden)
        <i class="bi bi-caret-down-fill small"></i>
    @else
        <i class="bi bi-chevron-expand small opacity-50"></i>
    @endif
</a>
