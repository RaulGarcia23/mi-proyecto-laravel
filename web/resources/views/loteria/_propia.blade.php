@php
    $tarjetas = [
        ['Décimos que te has llevado', number_format($sorteos->sum('decimos'), 0, ',', '.'), 'ticket', 'primary'],
        ['Pagado', \App\Support\Moneda::formatear($sorteos->sum('pagado')), 'cash-coin', 'success'],
        ['Debes', \App\Support\Moneda::formatear($sorteos->sum('debe')), 'hourglass-split', $sorteos->sum('debe') > 0 ? 'danger' : 'secondary'],
    ];
@endphp
@if ($sorteos->isEmpty())
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-ticket fs-3 d-block mb-2"></i>
            {{ $vinculado ? 'No te has llevado lotería de la hermandad.' : 'Tu usuario no está vinculado a ninguna ficha de hermano. Pide a secretaría que lo vincule.' }}
        </div>
    </div>
@else
    <div class="row g-3 mb-4">
        @foreach ($tarjetas as [$etiqueta, $valor, $icono, $color])
            <div class="col-sm-4">
                <div class="card tarjeta-dato h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icono bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icono }}"></i></div>
                        <div>
                            <div class="valor fs-4">{{ $valor }}</div>
                            <div class="etiqueta">{{ $etiqueta }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @foreach ($sorteos as $fila)
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ $fila['sorteo']->nombre }}</span>
                <span class="small text-muted">{{ $fila['sorteo']->fecha_sorteo ? 'Sorteo del '.$fila['sorteo']->fecha_sorteo->format('d/m/Y').' · ' : '' }}{{ $fila['sorteo']->numeros ? 'Nº '.$fila['sorteo']->numeros.' · ' : '' }}@euros($fila['sorteo']->precio) el décimo</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th class="ps-3">Serie</th><th class="text-center">Décimos</th><th class="text-end">A pagar</th><th class="text-end">Pagado</th><th class="text-end pe-3">Debes</th></tr></thead>
                    <tbody>
                    @foreach ($fila['series'] as $talonario)
                        @php
                            $pendiente = max(0, $talonario->pendiente((float) $fila['sorteo']->precio));
                        @endphp
                        <tr>
                            <td class="ps-3 fw-semibold">Nº {{ $talonario->numero }}<div class="small text-muted fw-normal">{{ $talonario->fecha_entrega ? 'Te la llevaste el '.$talonario->fecha_entrega->format('d/m/Y') : '' }}</div></td>
                            <td class="text-center">{{ $talonario->participaciones }}@if ($talonario->devueltas > 0)<div class="small text-muted">{{ $talonario->devueltas }} devueltos</div>@endif</td>
                            <td class="text-end">@euros($talonario->aLiquidar((float) $fila['sorteo']->precio))</td>
                            <td class="text-end">@euros($talonario->liquidado)</td>
                            <td class="text-end pe-3">
                                @if ($pendiente > 0)
                                    <span class="fw-semibold text-danger">@euros($pendiente)</span>
                                @else
                                    <span class="badge text-bg-success">Pagada</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="fw-semibold table-group-divider">
                    <tr>
                        <td class="ps-3">Total</td>
                        <td class="text-center">{{ $fila['decimos'] }}</td>
                        <td class="text-end">@euros($fila['a_pagar'])</td>
                        <td class="text-end">@euros($fila['pagado'])</td>
                        <td class="text-end pe-3 {{ $fila['debe'] > 0 ? 'text-danger' : '' }}">@euros($fila['debe'])</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endforeach
@endif
