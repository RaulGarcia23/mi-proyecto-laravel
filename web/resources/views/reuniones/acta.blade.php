@extends('layouts.app')

@section('titulo', 'Acta: '.$reunion->titulo)
@section('migas')
    <a href="{{ route('reuniones.index') }}">Reuniones</a> / <a href="{{ route('reuniones.show', $reunion->id) }}">{{ $reunion->fecha->format('d/m/Y') }}</a> / Acta
@endsection

@section('acciones')
    <a href="{{ route('reuniones.acta.pdf', $reunion->id) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Ver PDF</a>
    @if ($reunion->actaAprobada())
        <form method="post" action="{{ route('reuniones.acta.reabrir', $reunion->id) }}" data-confirmar="¿Reabrir el acta aprobada para modificarla?">
            @csrf
            <button class="btn btn-outline-warning"><i class="bi bi-unlock me-1"></i> Reabrir</button>
        </form>
    @endif
@endsection

@section('contenido')
    @if ($reunion->actaAprobada())
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bi bi-patch-check fs-5"></i>
            <div>Acta aprobada el {{ $reunion->fecha_aprobacion?->format('d/m/Y') }}. Para corregirla, pulsa «Reabrir».</div>
        </div>
    @endif

    <form method="post" action="{{ route('reuniones.acta.update', $reunion->id) }}">
        @csrf
        @method('put')
        <fieldset @disabled($reunion->actaAprobada())>
            <div class="row g-4">
                <div class="col-xl-8 d-flex flex-column gap-4">
                    <div class="card">
                        <div class="card-header fw-semibold"><i class="bi bi-clock me-1"></i> Datos de la sesión</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-sm-4 col-md-3">
                                    <label class="form-label" for="numero_acta">Nº de acta</label>
                                    <input type="number" min="1" class="form-control @error('numero_acta') is-invalid @enderror" id="numero_acta" name="numero_acta" value="{{ old('numero_acta', $reunion->numero_acta) }}">
                                </div>
                                <div class="col-sm-8 col-md-3">
                                    <label class="form-label" for="convocatoria_celebrada">Convocatoria</label>
                                    <select class="form-select" id="convocatoria_celebrada" name="convocatoria_celebrada">
                                        <option value="">—</option>
                                        @foreach (\App\Models\Reunion::CONVOCATORIAS as $clave => $nombre)
                                            <option value="{{ $clave }}" @selected(old('convocatoria_celebrada', $reunion->convocatoria_celebrada) === $clave)>{{ ucfirst($nombre) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="hora_inicio">Hora de inicio</label>
                                    <input type="time" class="form-control @error('hora_inicio') is-invalid @enderror" id="hora_inicio" name="hora_inicio" value="{{ old('hora_inicio', $reunion->hora('hora_inicio')) }}">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="hora_fin">Hora de cierre</label>
                                    <input type="time" class="form-control @error('hora_fin') is-invalid @enderror" id="hora_fin" name="hora_fin" value="{{ old('hora_fin', $reunion->hora('hora_fin')) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="preside">Preside</label>
                                    <input class="form-control" id="preside" name="preside" maxlength="150" list="miembros-junta" value="{{ old('preside', $firmantes['preside']) }}">
                                    <div class="form-text">Firma como: {{ $firmantes['cargo_preside'] }}</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="secretario">Secretario/a</label>
                                    <input class="form-control" id="secretario" name="secretario" maxlength="150" list="miembros-junta" value="{{ old('secretario', $firmantes['secretario']) }}">
                                    <div class="form-text">Firma como: {{ $firmantes['cargo_secretario'] }}</div>
                                </div>
                            </div>
                            @include('reuniones._datalist-junta')
                            <div class="form-text mt-2">
                                Se proponen el presidente/a y el secretario/a de la junta del año {{ $reunion->anioCofrade->nombre }}; puedes elegir otro miembro de la lista o escribir cualquier nombre.
                                Si firma, por ejemplo, el vicepresidente/a, el acta lo indica sola.
                                Asistentes registrados: <a href="{{ route('reuniones.show', $reunion->id) }}">{{ $totalAsistentes }}</a> (se adjuntan al final del acta).
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header fw-semibold"><i class="bi bi-list-ol me-1"></i> Desarrollo del orden del día</div>
                        <div class="card-body d-flex flex-column gap-4">
                            @forelse ($reunion->puntos as $punto)
                                <div>
                                    <h6 class="fw-semibold mb-2">{{ $punto->orden }}. {{ $punto->titulo }}</h6>
                                    <textarea class="form-control mb-2 @error('puntos.'.$punto->id.'.desarrollo') is-invalid @enderror" name="puntos[{{ $punto->id }}][desarrollo]" rows="4" maxlength="20000" placeholder="Qué se trató, intervenciones…" aria-label="Desarrollo del punto {{ $punto->orden }}">{{ old('puntos.'.$punto->id.'.desarrollo', $punto->desarrollo) }}</textarea>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-check2-square me-1"></i> Acuerdo</span>
                                        <textarea class="form-control @error('puntos.'.$punto->id.'.acuerdo') is-invalid @enderror" name="puntos[{{ $punto->id }}][acuerdo]" rows="2" maxlength="5000" placeholder="Opcional" aria-label="Acuerdo del punto {{ $punto->orden }}">{{ old('puntos.'.$punto->id.'.acuerdo', $punto->acuerdo) }}</textarea>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted">
                                    Esta reunión no tiene orden del día.
                                    @unless ($reunion->actaAprobada())
                                        <a href="{{ route('reuniones.edit', $reunion->id) }}">Añádelo desde «Editar»</a>.
                                    @endunless
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card position-sticky" style="top: 1rem">
                        <div class="card-header fw-semibold"><i class="bi bi-patch-check me-1"></i> Estado</div>
                        <div class="card-body">
                            <label class="form-label" for="estado_acta">Estado del acta</label>
                            <select class="form-select mb-3" id="estado_acta" name="estado_acta">
                                @foreach (\App\Models\Reunion::ESTADOS_ACTA as $clave => $nombre)
                                    <option value="{{ $clave }}" @selected(old('estado_acta', $reunion->estado_acta) === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                            <label class="form-label" for="fecha_aprobacion">Fecha de aprobación</label>
                            <input type="date" class="form-control @error('fecha_aprobacion') is-invalid @enderror" id="fecha_aprobacion" name="fecha_aprobacion" value="{{ old('fecha_aprobacion', $reunion->fecha_aprobacion?->format('Y-m-d')) }}">
                            @error('fecha_aprobacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Normalmente, la de la siguiente sesión. Una vez aprobada, el acta queda bloqueada.</div>
                            <button class="btn btn-primary w-100 mt-4"><i class="bi bi-check-lg me-1"></i> Guardar acta</button>
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>
    </form>
@endsection
