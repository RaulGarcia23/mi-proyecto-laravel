@extends('layouts.app')

@section('titulo', 'Nueva remesa SEPA')
@section('migas')
    <a href="{{ route('cuotas.remesas.index') }}">Remesas SEPA</a> / Nueva
@endsection

@section('contenido')
    @if (! $idAcreedor)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-1"></i> Antes de generar remesas hay que indicar el CIF de la hermandad
            @can('usuarios.gestionar')
                en <a href="{{ route('ajustes.index') }}">Ajustes</a>.
            @else
                (pídeselo al administrador).
            @endcan
        </div>
    @endif
    @if ($cuentas->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-1"></i> Ninguna cuenta de tesorería tiene IBAN. Añádelo a la cuenta del banco en
            @can('tesoreria.editar')<a href="{{ route('catalogos.listar', 'cuentas') }}">Catálogos › Cuentas</a>@else Catálogos › Cuentas @endcan.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-5">
            <form method="post" id="form-remesa" action="{{ route('cuotas.remesas.store') }}" class="card">
                @csrf
                <input type="hidden" name="anio_cofrade_id" value="{{ $anio->id }}">
                <input type="hidden" name="incluir_devueltos" value="{{ $incluirDevueltos ? 1 : 0 }}">
                <input type="hidden" name="seleccion" value="1">
                <div class="card-header fw-semibold"><i class="bi bi-bank me-1"></i> Datos de la remesa</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="cuenta_id">Cuenta de abono</label>
                        <select class="form-select @error('cuenta_id') is-invalid @enderror" id="cuenta_id" name="cuenta_id" required>
                            @foreach ($cuentas as $cuenta)
                                <option value="{{ $cuenta->id }}" @selected((int) old('cuenta_id') === $cuenta->id)>{{ $cuenta->nombre }} · {{ \App\Support\Iban::ocultar((string) $cuenta->iban) }}</option>
                            @endforeach
                        </select>
                        @error('cuenta_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="fecha_cobro">Fecha de cobro</label>
                        <input type="date" class="form-control @error('fecha_cobro') is-invalid @enderror" id="fecha_cobro" name="fecha_cobro" min="{{ now()->addDay()->toDateString() }}" value="{{ old('fecha_cobro', $fechaPropuesta->toDateString()) }}" required>
                        <div class="form-text">El banco suele pedir que la remesa se envíe al menos 2 días hábiles antes.</div>
                        @error('fecha_cobro')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="concepto">Concepto</label>
                        <input class="form-control @error('concepto') is-invalid @enderror" id="concepto" name="concepto" maxlength="100" value="{{ old('concepto', 'Cuota hermandad '.$anio->nombre) }}" required>
                        <div class="form-text">Aparece en el extracto de cada hermano, seguido de su número.</div>
                        @error('concepto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100" @disabled($candidatos['validos']->isEmpty() || ! $idAcreedor || $cuentas->isEmpty())>
                        <i class="bi bi-check-lg me-1"></i> Crear remesa con los recibos marcados
                    </button>
                    <div class="form-text">Hay {{ $candidatos['validos']->count() }} {{ $candidatos['validos']->count() === 1 ? 'recibo' : 'recibos' }} (@euros($candidatos['total'])). Desmarca los que no quieras pasar al banco, por ejemplo si alguien ya ha pagado en mano.</div>
                </div>
            </form>
        </div>

        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-list-check me-1"></i> Recibos que se incluirán</span>
                    <form method="get" class="d-flex gap-2 align-items-center">
                        <select name="anio_cofrade_id" class="form-select form-select-sm" data-autoenviar aria-label="Año cofrade">
                            @foreach ($anios as $a)
                                <option value="{{ $a->id }}" @selected($a->id === $anio->id)>{{ $a->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="form-check form-switch mb-0 text-nowrap">
                            <input type="hidden" name="incluir_devueltos" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="incluir_devueltos" name="incluir_devueltos" value="1" data-autoenviar @checked($incluirDevueltos)>
                            <label class="form-check-label small" for="incluir_devueltos">Volver a pasar devueltos</label>
                        </div>
                    </form>
                </div>
                <div class="table-responsive" style="max-height: 480px">
                    <table class="table table-sm mb-0">
                        <thead><tr><th class="ps-3" style="width: 1%"><input class="form-check-input" type="checkbox" data-marcar-todos="recibos[]" checked aria-label="Marcar todos"></th><th>Recibo</th><th>Hermano</th><th>Titular</th><th class="text-end pe-3">Importe</th></tr></thead>
                        <tbody>
                        @forelse ($candidatos['validos'] as $recibo)
                            <tr>
                                <td class="ps-3"><input class="form-check-input" type="checkbox" name="recibos[]" value="{{ $recibo->id }}" form="form-remesa" checked aria-label="Incluir el recibo {{ $recibo->numero }}"></td>
                                <td class="font-monospace small">{{ $recibo->numero }}@if ($recibo->estado === 'devuelto') <span class="badge text-bg-danger">devuelto</span>@endif</td>
                                <td>{{ $recibo->hermano->nombre_listado }}</td>
                                <td class="small">{{ $recibo->hermano->titular_nombre ?: '—' }}<div class="text-muted">{{ $recibo->hermano->iban_oculto }}</div></td>
                                <td class="text-end pe-3">@euros($recibo->importe)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No hay recibos domiciliados pendientes en {{ $anio->nombre }}. ¿Has generado los recibos en <a href="{{ route('cuotas.cobro', ['anio_cofrade_id' => $anio->id]) }}">Cobro de cuotas</a>?</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($candidatos['sin_iban']->isNotEmpty())
                    <div class="card-footer bg-body small text-danger">
                        <i class="bi bi-exclamation-triangle me-1"></i> {{ $candidatos['sin_iban']->count() }} recibos domiciliados no se incluyen porque el IBAN no es válido:
                        {{ $candidatos['sin_iban']->map(fn ($r) => $r->hermano->numero)->implode(', ') }}. Corrige el IBAN en la ficha del hermano.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
