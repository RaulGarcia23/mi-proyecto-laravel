@extends('layouts.app')

@php($editando = $movimiento->exists)

@section('titulo', $editando ? 'Editar movimiento' : 'Nuevo movimiento')
@section('migas')
    <a href="{{ route('tesoreria.movimientos.index') }}">Ingresos y gastos</a>
@endsection

@section('contenido')
    <form method="post" enctype="multipart/form-data" action="{{ $editando ? route('tesoreria.movimientos.update', $movimiento->id) : route('tesoreria.movimientos.store') }}" data-formulario-movimiento novalidate>
        @csrf
        @if ($editando)
            @method('put')
        @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="btn-group w-100 mb-4" role="group" aria-label="Tipo de movimiento">
                            @foreach (\App\Models\Movimiento::TIPOS as $valor => $texto)
                                <input type="radio" class="btn-check" name="tipo" id="tipo-{{ $valor }}" value="{{ $valor }}" autocomplete="off" @checked(old('tipo', $movimiento->tipo) === $valor)>
                                <label class="btn btn-lg {{ $valor === 'ingreso' ? 'btn-outline-success' : 'btn-outline-danger' }}" for="tipo-{{ $valor }}">
                                    <i class="bi bi-{{ $valor === 'ingreso' ? 'arrow-down-left-circle' : 'arrow-up-right-circle' }} me-1"></i> {{ $texto }}
                                </label>
                            @endforeach
                        </div>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="concepto">Concepto *</label>
                                <input class="form-control @error('concepto') is-invalid @enderror" id="concepto" name="concepto" value="{{ old('concepto', $movimiento->concepto) }}" required maxlength="255" placeholder="Ej.: Flores para el triduo">
                                @error('concepto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="fecha">Fecha *</label>
                                <input type="date" class="form-control @error('fecha') is-invalid @enderror" id="fecha" name="fecha" value="{{ old('fecha', $movimiento->fecha?->format('Y-m-d')) }}" required>
                                @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="categoria_id">Categoría *</label>
                                <select class="form-select @error('categoria_id') is-invalid @enderror" id="categoria_id" name="categoria_id" required>
                                    <option value="">—</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}" data-tipo="{{ $categoria->tipo }}" @selected((int) old('categoria_id', $movimiento->categoria_id) === $categoria->id)>{{ $categoria->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('categoria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cuenta_id">Cuenta *</label>
                                <select class="form-select @error('cuenta_id') is-invalid @enderror" id="cuenta_id" name="cuenta_id" required>
                                    @foreach ($cuentas as $cuenta)
                                        <option value="{{ $cuenta->id }}" @selected((int) old('cuenta_id', $movimiento->cuenta_id) === $cuenta->id)>{{ $cuenta->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('cuenta_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="proveedor_id">Proveedor / pagador</label>
                                <select class="form-select @error('proveedor_id') is-invalid @enderror" id="proveedor_id" name="proveedor_id">
                                    <option value="">—</option>
                                    @foreach ($proveedores as $proveedor)
                                        <option value="{{ $proveedor->id }}" @selected((int) old('proveedor_id', $movimiento->proveedor_id) === $proveedor->id)>{{ $proveedor->nombre }}</option>
                                    @endforeach
                                </select>
                                @can('tesoreria.editar')
                                    <div class="form-text"><a href="{{ route('catalogos.create', 'proveedores') }}" target="_blank">+ Nuevo proveedor</a> (recarga la página después)</div>
                                @endcan
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="numero_factura">Nº de factura / justificante</label>
                                <input class="form-control @error('numero_factura') is-invalid @enderror" id="numero_factura" name="numero_factura" value="{{ old('numero_factura', $movimiento->numero_factura) }}" maxlength="50">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-currency-euro me-1"></i> Importe</span>
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="con_iva" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="con_iva" name="con_iva" value="1" @checked(old('con_iva', $movimiento->con_iva))>
                            <label class="form-check-label" for="con_iva">Desglosar IVA</label>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3" data-bloque-sin-iva>
                            <div class="col-md-6">
                                <label class="form-label" for="importe">Importe total (€) *</label>
                                <input type="number" step="0.01" min="0.01" class="form-control form-control-lg @error('importe') is-invalid @enderror" id="importe" name="importe" value="{{ old('importe', $movimiento->con_iva ? null : $movimiento->importe) }}">
                                @error('importe')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="row g-3 align-items-end" data-bloque-iva>
                            <div class="col-md-4">
                                <label class="form-label" for="base_imponible">Base imponible (€) *</label>
                                <input type="number" step="0.01" min="0.01" class="form-control @error('base_imponible') is-invalid @enderror" id="base_imponible" name="base_imponible" value="{{ old('base_imponible', $movimiento->base_imponible) }}">
                                @error('base_imponible')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="iva_porcentaje">% IVA *</label>
                                <input type="number" step="0.01" min="0" max="100" class="form-control @error('iva_porcentaje') is-invalid @enderror" id="iva_porcentaje" name="iva_porcentaje" list="tipos-iva" value="{{ old('iva_porcentaje', $movimiento->iva_porcentaje !== null ? (float) $movimiento->iva_porcentaje : 21) }}">
                                <datalist id="tipos-iva">
                                    @foreach (\App\Models\Movimiento::TIPOS_IVA as $tipoIva)
                                        <option value="{{ $tipoIva }}">
                                    @endforeach
                                </datalist>
                                @error('iva_porcentaje')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <div class="p-3 rounded bg-body-tertiary">
                                    <div class="d-flex justify-content-between small"><span>IVA</span><span data-iva-calculado>0,00 €</span></div>
                                    <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span data-total-calculado>0,00 €</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header fw-semibold"><i class="bi bi-paperclip me-1"></i> Factura o justificante</div>
                    <div class="card-body">
                        <label class="zona-subida w-100 @error('factura') border-danger @enderror" for="factura" data-zona-subida>
                            <i class="bi bi-cloud-arrow-up fs-1 text-primary"></i>
                            <span class="d-block fw-semibold mt-1">Arrastra aquí la factura o pulsa para elegirla</span>
                            <span class="d-block small text-muted">PDF, JPG, PNG o WEBP · máximo 10 MB · desde el móvil puedes hacer una foto</span>
                            <span class="d-block small mt-2 text-primary" data-nombre-fichero></span>
                            <input type="file" class="d-none" id="factura" name="factura" accept="application/pdf,image/jpeg,image/png,image/webp" capture="environment">
                        </label>
                        @error('factura')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @if ($editando && $movimiento->factura_ruta)
                            <div class="d-flex align-items-center gap-3 mt-3">
                                <a href="{{ route('tesoreria.movimientos.factura', $movimiento->id) }}" target="_blank"><i class="bi bi-file-earmark-text me-1"></i>{{ $movimiento->factura_nombre }}</a>
                                <div class="form-check mb-0">
                                    <input type="hidden" name="quitar_factura" value="0">
                                    <input class="form-check-input" type="checkbox" name="quitar_factura" id="quitar_factura" value="1">
                                    <label class="form-check-label" for="quitar_factura">Quitar factura</label>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="estado">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                @foreach (\App\Models\Movimiento::ESTADOS as $valor => $texto)
                                    <option value="{{ $valor }}" @selected(old('estado', $movimiento->estado) === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Los pendientes no cuentan en el saldo hasta marcarlos como pagados.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="anio_cofrade_id">Año cofrade</label>
                            <select class="form-select" id="anio_cofrade_id" name="anio_cofrade_id">
                                <option value="">Automático según la fecha</option>
                                @foreach ($anios as $anio)
                                    <option value="{{ $anio->id }}" @selected((int) old('anio_cofrade_id', $movimiento->anio_cofrade_id) === $anio->id)>{{ $anio->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="observaciones">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="4" maxlength="5000">{{ old('observaciones', $movimiento->observaciones) }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ $editando ? route('tesoreria.movimientos.show', $movimiento->id) : route('tesoreria.movimientos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </form>
@endsection
