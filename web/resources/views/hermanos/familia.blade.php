@extends('layouts.app')

@section('titulo', 'Mi ficha y mi familia')
@section('migas', 'Hermanos que viven en tu mismo domicilio')

@section('contenido')
    <div class="card">
        @if ($familia->isEmpty())
            <div class="card-body text-muted text-center py-5"><i class="bi bi-person-slash fs-3 d-block mb-2"></i>Tu usuario no está vinculado a ninguna ficha de hermano. Pide a secretaría que lo vincule.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-3">Nº</th><th>Hermano</th><th class="d-none d-lg-table-cell">Domicilio</th><th class="text-center">Edad</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($familia as $hermano)
                        <tr>
                            <td class="ps-3 fw-semibold text-primary">{{ $hermano->numero }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar">{{ mb_substr($hermano->nombre, 0, 1) }}{{ mb_substr($hermano->apellido1, 0, 1) }}</span>
                                    <div>
                                        <a href="{{ route('hermanos.show', $hermano->id) }}" class="fw-semibold text-body">{{ $hermano->nombre_listado }}</a>
                                        @if ($hermano->id === $propioId)<span class="badge text-bg-primary ms-1">Tú</span>@endif
                                        @if ($hermano->baja)<span class="badge text-bg-secondary ms-1">Baja</span>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-lg-table-cell small">{{ $hermano->domicilio }}<div class="text-muted">{{ $hermano->direccion_completa }}</div></td>
                            <td class="text-center">{{ $hermano->edad ?? '—' }}</td>
                            <td class="text-end pe-3"><a href="{{ route('hermanos.show', $hermano->id) }}" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Ver ficha"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
