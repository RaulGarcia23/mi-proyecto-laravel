@extends('layouts.app')

@section('titulo', $evento->exists ? 'Editar acto' : 'Nuevo acto')
@section('migas')
    <a href="{{ route('agenda.index') }}">Agenda</a>
@endsection

@section('acciones')
    @if ($evento->exists)
        <form method="post" action="{{ route('agenda.destroy', $evento->id) }}" data-confirmar="¿Eliminar este acto de la agenda?">
            @csrf
            @method('delete')
            <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Eliminar</button>
        </form>
    @endif
@endsection

@section('contenido')
    <div class="card" style="max-width: 760px">
        <div class="card-body">
            <form method="post" action="{{ $evento->exists ? route('agenda.update', $evento->id) : route('agenda.store') }}">
                @csrf
                @if ($evento->exists)
                    @method('put')
                @endif
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="titulo">Título</label>
                        <input class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" maxlength="150" required value="{{ old('titulo', $evento->titulo) }}" placeholder="Ej.: Triduo en honor a Ntra. Sra. del Alba">
                        @error('titulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tipo">Tipo</label>
                        <select class="form-select" id="tipo" name="tipo">
                            @foreach (\App\Models\Evento::TIPOS as $clave => $nombre)
                                <option value="{{ $clave }}" @selected(old('tipo', $evento->tipo) === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="fecha">Fecha</label>
                        <input type="date" class="form-control @error('fecha') is-invalid @enderror" id="fecha" name="fecha" required value="{{ old('fecha', $evento->inicio?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="hora_inicio">Hora de inicio</label>
                        <input type="time" class="form-control @error('hora_inicio') is-invalid @enderror" id="hora_inicio" name="hora_inicio" value="{{ old('hora_inicio', $evento->todo_el_dia ? '' : $evento->inicio?->format('H:i')) }}">
                        @error('hora_inicio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="todo_el_dia" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="todo_el_dia" name="todo_el_dia" value="1" @checked(old('todo_el_dia', $evento->todo_el_dia))>
                            <label class="form-check-label" for="todo_el_dia">Todo el día</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="fecha_fin">Termina el (opcional)</label>
                        <input type="date" class="form-control @error('fecha_fin') is-invalid @enderror" id="fecha_fin" name="fecha_fin" value="{{ old('fecha_fin', $evento->fin && ! $evento->fin->isSameDay($evento->inicio) ? $evento->fin->format('Y-m-d') : '') }}">
                        <div class="form-text">Para triduos, quinarios…</div>
                        @error('fecha_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="hora_fin">Hora de fin</label>
                        <input type="time" class="form-control" id="hora_fin" name="hora_fin" value="{{ old('hora_fin', $evento->fin && ! $evento->todo_el_dia ? $evento->fin->format('H:i') : '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="lugar">Lugar</label>
                        <input class="form-control" id="lugar" name="lugar" maxlength="150" value="{{ old('lugar', $evento->lugar) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="descripcion">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3" maxlength="2000">{{ old('descripcion', $evento->descripcion) }}</textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="publico" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="publico" name="publico" value="1" @checked(old('publico', $evento->publico))>
                            <label class="form-check-label" for="publico">Mostrar en los próximos actos de la web pública</label>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Guardar</button>
                    <a href="{{ route('agenda.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
