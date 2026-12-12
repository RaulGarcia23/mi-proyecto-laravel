@extends('layouts.app')

@section('titulo', 'Subir ingresos y gastos desde Excel')
@section('migas')
    <a href="{{ route('tesoreria.index') }}">Tesorería</a> / <a href="{{ route('tesoreria.movimientos.index') }}">Ingresos y gastos</a>
@endsection

@section('contenido')
    @if ($pendiente)
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-hourglass-split"></i>
            <span>Tienes un fichero subido sin confirmar.</span>
            <a href="{{ route('tesoreria.movimientos.excel.revisar') }}" class="alert-link ms-auto">Revisar la importación</a>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-6 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header fw-semibold"><span class="badge text-bg-primary me-2">1</span> Descarga la plantilla</div>
                <div class="card-body">
                    <p class="small text-muted">Trae las columnas que se pueden importar y, en la hoja «Instrucciones», las categorías y cuentas que existen.</p>
                    <a href="{{ route('tesoreria.movimientos.excel.plantilla') }}" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i> Descargar plantilla</a>
                </div>
            </div>
            <div class="card">
                <div class="card-header fw-semibold"><span class="badge text-bg-primary me-2">2</span> Rellénala y súbela</div>
                <div class="card-body">
                    <form method="post" action="{{ route('tesoreria.movimientos.excel.subir') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        @csrf
                        <div>
                            <label class="form-label" for="fichero">Fichero Excel (.xlsx)</label>
                            <input type="file" class="form-control @error('fichero') is-invalid @enderror" id="fichero" name="fichero" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            @error('fichero')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary align-self-start"><i class="bi bi-upload me-1"></i> Subir y revisar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Cómo funciona</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li class="mb-1">Una fila por cada ingreso o gasto. Obligatorios: <strong>Fecha</strong>, <strong>Concepto</strong>, <strong>Categoría</strong> e <strong>Importe</strong>.</li>
                        <li class="mb-1">El <strong>Tipo</strong> (Ingreso o Gasto) puede quedar vacío: se toma el de la categoría. Un importe en negativo se entiende como gasto.</li>
                        <li class="mb-1">La <strong>Cuenta</strong> y la <strong>Categoría</strong> tienen que escribirse como están en la aplicación (da igual mayúsculas y tildes).</li>
                        <li class="mb-1">El <strong>Estado</strong> vacío se entiende como pagado. El proveedor es opcional.</li>
                        <li class="mb-1">El año cofrade se pone solo según la fecha.</li>
                        <li class="mb-1">Si una fila es igual a un movimiento que ya está apuntado (misma fecha, tipo, cuenta, importe y concepto) no se importa, así puedes volver a subir el mismo fichero sin duplicar.</li>
                        <li>Antes de guardar verás <strong>todo lo que se va a importar</strong> y los errores. Nada se guarda hasta que pulses «Importar».</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
