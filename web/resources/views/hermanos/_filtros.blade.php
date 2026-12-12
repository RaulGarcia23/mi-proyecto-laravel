@php
    $campos ??= ['q', 'estado', 'sexo', 'edad', 'costalero', 'trono', 'anio', 'entidad', 'orden'];
    $f = $filtro ?? new \App\DTO\FiltroHermanos();
@endphp
<div class="rejilla-filtros">
    @if (in_array('q', $campos))
        <div class="ancho-2">
            <label class="form-label small" for="f-q">Buscar</label>
            <input type="search" id="f-q" name="q" value="{{ $f->texto }}" class="form-control form-control-sm" placeholder="Nombre, apellidos, nº, DNI…">
        </div>
    @endif
    @if (in_array('estado', $campos))
        <div>
            <label class="form-label small" for="f-estado">Estado</label>
            <select id="f-estado" name="estado" class="form-select form-select-sm">
                @foreach (\App\DTO\FiltroHermanos::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected($f->estado === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if (in_array('sexo', $campos))
        <div>
            <label class="form-label small" for="f-sexo">Sexo</label>
            <select id="f-sexo" name="sexo" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach (\App\Models\Hermano::SEXOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected($f->sexo === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if (in_array('edad', $campos))
        <div>
            <label class="form-label small" for="f-edad-min">Edad (años)</label>
            <div class="input-group input-group-sm">
                <input type="number" id="f-edad-min" name="edad_min" min="0" max="120" value="{{ $f->edadMinima }}" class="form-control" placeholder="Desde" aria-label="Edad mínima">
                <input type="number" name="edad_max" min="0" max="120" value="{{ $f->edadMaxima }}" class="form-control" placeholder="Hasta" aria-label="Edad máxima">
            </div>
        </div>
    @endif
    @if (in_array('costalero', $campos))
        <div>
            <label class="form-label small" for="f-costalero">Costalero</label>
            <select id="f-costalero" name="costalero" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="1" @selected($f->costalero === true)>Sí</option>
                <option value="0" @selected($f->costalero === false)>No</option>
            </select>
        </div>
    @endif
    @if (in_array('trono', $campos))
        <div>
            <label class="form-label small" for="f-trono">Trono</label>
            <select id="f-trono" name="trono_id" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach ($tronos as $trono)
                    <option value="{{ $trono->id }}" @selected($f->tronoId === $trono->id)>{{ $trono->nombre }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if (in_array('anio', $campos))
        <div>
            <label class="form-label small" for="f-anio">Año de alta</label>
            <select id="f-anio" name="anio_alta_id" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach ($anios as $anio)
                    <option value="{{ $anio->id }}" @selected($f->anioAltaId === $anio->id)>{{ $anio->nombre }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if (in_array('entidad', $campos))
        <div>
            <label class="form-label small" for="f-entidad">Domicilio de pago</label>
            <select id="f-entidad" name="entidad_pago_id" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach ($entidadesPago as $entidad)
                    <option value="{{ $entidad->id }}" @selected($f->entidadPagoId === $entidad->id)>{{ $entidad->descripcion }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if (in_array('orden', $campos))
        <div>
            <label class="form-label small" for="f-orden">Ordenar por</label>
            <select id="f-orden" name="orden" class="form-select form-select-sm">
                @foreach (\App\DTO\FiltroHermanos::ORDENES as $valor => $texto)
                    <option value="{{ $valor }}" @selected($f->orden === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
    @endif
</div>
