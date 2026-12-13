@extends('layouts.app')

@section('titulo', 'Costaleros')
@section('migas', 'Año cofrade '.$anio->nombre)

@section('acciones')
    <form method="get" class="d-flex gap-2">
        <select name="trono_id" class="form-select" data-autoenviar aria-label="Paso">
            <option value="">Todos los pasos</option>
            @foreach ($tronos as $trono)
                <option value="{{ $trono->id }}" @selected($tronoId === $trono->id)>{{ $trono->nombre }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('costaleros.pdf', array_filter(['trono_id' => $tronoId])) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Cuadrante PDF</a>
    @can('reuniones.editar')
        <a href="{{ route('reuniones.create') }}" class="btn btn-outline-primary" data-bs-toggle="tooltip" title="Crea una reunión de tipo «Ensayo» o «Igualá» y pasa lista por número"><i class="bi bi-plus-lg me-1"></i> Ensayo / igualá</a>
    @endcan
@endsection

@section('contenido')
    <p class="text-muted small">La altura, la trabajadera y el puesto se rellenan en la ficha de cada hermano (Editar › Hermandad). La asistencia cuenta los ensayos e igualás de este año cofrade.</p>
    @forelse ($cuadrante as $paso => $datos)
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold"><i class="bi bi-flag me-1"></i> {{ $paso }}</span>
                <span class="small text-muted">{{ $datos['costaleros']->count() }} costaleros{{ $datos['altura_media'] ? ' · altura media '.number_format($datos['altura_media'], 1, ',', '.').' cm' : '' }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Trabajadera</th><th>Hermano</th><th class="text-end">Altura</th><th>Puesto</th><th>Teléfono</th><th class="text-center">Ensayos</th></tr></thead>
                    <tbody>
                    @foreach ($datos['trabajaderas'] as $trabajadera => $costaleros)
                        @foreach ($costaleros as $costalero)
                            <tr>
                                <td class="fw-semibold">{{ $loop->first ? (is_int($trabajadera) ? 'Nº '.$trabajadera : $trabajadera) : '' }}</td>
                                <td>@can('hermanos.ver')<a href="{{ route('hermanos.show', $costalero->id) }}" class="text-body">{{ $costalero->nombre_listado }}</a>@else{{ $costalero->nombre_listado }}@endcan <span class="small text-muted">nº {{ $costalero->numero }}</span></td>
                                <td class="text-end">{{ $costalero->altura_cm ? $costalero->altura_cm.' cm' : '—' }}</td>
                                <td>{{ \App\Models\Hermano::PUESTOS_COSTALERO[$costalero->puesto_costalero] ?? '' }}</td>
                                <td class="small">{{ $costalero->telefono }}</td>
                                <td class="text-center"><span class="badge text-bg-{{ ($asistencias[$costalero->id] ?? 0) > 0 ? 'success' : 'secondary' }}">{{ $asistencias[$costalero->id] ?? 0 }}</span></td>
                            </tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-people fs-3 d-block mb-2"></i>No hay hermanos marcados como costaleros.</div></div>
    @endforelse
@endsection
