<datalist id="miembros-junta">
    @foreach ($miembrosJunta as $miembro)
        <option value="{{ $miembro['nombre'] }}">{{ $miembro['cargo'] }}</option>
    @endforeach
</datalist>
