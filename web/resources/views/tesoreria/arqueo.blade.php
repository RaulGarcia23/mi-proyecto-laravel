@extends('layouts.app')

@section('titulo', 'Arqueo de caja')
@section('migas')
    <a href="{{ route('tesoreria.index') }}">Tesorería</a>
@endsection

@section('contenido')
    <div class="row g-4">
        <div class="col-xl-5 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-wallet2 me-1"></i> Saldo según los movimientos</div>
                <ul class="list-group list-group-flush">
                    @forelse ($cuentas as $fila)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $fila['cuenta']->nombre }} <span class="small text-muted">({{ \App\Models\Cuenta::TIPOS[$fila['cuenta']->tipo] ?? $fila['cuenta']->tipo }})</span></span>
                            <strong class="text-nowrap">@euros($fila['saldo'])</strong>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No hay cuentas. Créalas en Catálogos › Cuentas.</li>
                    @endforelse
                </ul>
                <div class="card-footer bg-body small text-muted">Saldo inicial de la cuenta más los ingresos y menos los gastos ya pagados.</div>
            </div>

            @can('tesoreria.editar')
                @if ($cuentas !== [])
                    <div class="card">
                        <div class="card-header fw-semibold"><i class="bi bi-calculator me-1"></i> Hacer un arqueo</div>
                        <div class="card-body">
                            <form method="post" action="{{ route('tesoreria.arqueo.store') }}" class="row g-3">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label" for="cuenta_id">Cuenta</label>
                                    <select class="form-select" id="cuenta_id" name="cuenta_id" required>
                                        @foreach ($cuentas as $fila)
                                            <option value="{{ $fila['cuenta']->id }}" @selected((int) old('cuenta_id') === $fila['cuenta']->id)>{{ $fila['cuenta']->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="fecha">Fecha</label>
                                    <input type="date" class="form-control" id="fecha" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="contado">Dinero contado (€)</label>
                                    <input type="number" step="0.01" class="form-control @error('contado') is-invalid @enderror" id="contado" name="contado" value="{{ old('contado') }}" required>
                                    @error('contado')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="observaciones">Observaciones</label>
                                    <input class="form-control" id="observaciones" name="observaciones" maxlength="500" value="{{ old('observaciones') }}" placeholder="Ej.: falta apuntar el ticket de las flores">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar arqueo</button>
                                    <div class="form-text">Se compara con el saldo de la cuenta en esa fecha. Si no cuadra, revisa si falta apuntar algún gasto o ingreso.</div>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endcan
        </div>

        <div class="col-xl-7">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Últimos arqueos</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th class="ps-3">Fecha</th><th>Cuenta</th><th class="text-end">Contado</th><th class="text-end">Según movimientos</th><th class="text-end">Diferencia</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($arqueos as $arqueo)
                            <tr>
                                <td class="ps-3 text-nowrap">{{ $arqueo->fecha->format('d/m/Y') }}<div class="small text-muted">{{ $arqueo->autor?->name }}</div></td>
                                <td>{{ $arqueo->cuenta->nombre }}@if ($arqueo->observaciones)<div class="small text-muted">{{ $arqueo->observaciones }}</div>@endif</td>
                                <td class="text-end text-nowrap">@euros($arqueo->contado)</td>
                                <td class="text-end text-nowrap">@euros($arqueo->saldo)</td>
                                <td class="text-end text-nowrap">
                                    @if ($arqueo->diferencia() === 0.0)
                                        <span class="badge text-bg-success">Cuadra</span>
                                    @else
                                        <span class="fw-semibold {{ $arqueo->diferencia() > 0 ? 'text-warning-emphasis' : 'text-danger' }}">{{ $arqueo->diferencia() > 0 ? 'Sobran' : 'Faltan' }} @euros(abs($arqueo->diferencia()))</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    @can('tesoreria.editar')
                                        <form method="post" action="{{ route('tesoreria.arqueo.destroy', $arqueo->id) }}" data-confirmar="¿Eliminar este arqueo?">
                                            @csrf
                                            @method('delete')
                                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-calculator fs-3 d-block mb-2"></i>Todavía no se ha hecho ningún arqueo.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
