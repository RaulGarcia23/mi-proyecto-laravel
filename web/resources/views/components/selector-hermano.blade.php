@props([
    'campo' => 'numero',
    'valor' => 'numero',
    'id' => null,
    'hermano' => null,
    'requerido' => false,
    'enviarAlElegir' => false,
    'autofocus' => false,
    'tamano' => null,
    'placeholder' => 'Busca por nombre, apellidos o nº de hermano…',
])
@php
    $id ??= $campo;
    $actual = $valor === 'id' ? $hermano?->id : $hermano?->numero;
    $numero = old($campo, $actual);
    $texto = $hermano && (string) $numero === (string) $actual ? $hermano->numero.' · '.$hermano->nombre_listado : ($valor === 'id' ? '' : (string) $numero);
@endphp
<div class="selector-hermano position-relative" data-selector-hermano data-valor="{{ $valor }}" data-url="{{ route('hermanos.buscar') }}" @if ($enviarAlElegir) data-enviar-al-elegir @endif>
    <input type="hidden" name="{{ $campo }}" value="{{ $numero }}" data-numero-hermano>
    <div @class(['input-group', 'input-group-lg' => $tamano === 'lg', 'input-group-sm' => $tamano === 'sm', 'has-validation' => $errors->has($campo)])>
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="search" id="{{ $id }}" @class(['form-control', 'is-invalid' => $errors->has($campo)]) value="{{ $texto }}" placeholder="{{ $placeholder }}"
               autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $id }}-resultados"
               @required($requerido) @if ($autofocus) autofocus @endif data-texto-hermano>
        @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="list-group shadow resultados-hermano" id="{{ $id }}-resultados" role="listbox" hidden></div>
</div>
