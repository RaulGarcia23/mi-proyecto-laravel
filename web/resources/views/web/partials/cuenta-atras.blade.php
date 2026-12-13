<section class="web-seccion web-seccion-negra text-center">
    <div class="container">
        <h2 class="web-titulo-seccion text-white mb-1">{{ $titulo ?? 'Estación de penitencia' }}</h2>
        <p class="mb-0 opacity-75">{{ \Illuminate\Support\Str::ucfirst($salida->translatedFormat('l j \d\e F')) }}{{ $salida->format('H:i') !== '00:00' ? ' · salida a las '.$salida->format('H:i') : '' }}</p>
        @php
            $resto = max(0, now()->diffInMinutes($salida, false));
        @endphp
        <div class="web-cuenta-atras" data-cuenta-atras="{{ $salida->toIso8601String() }}" role="timer" aria-label="Tiempo que falta para la salida">
            <div><strong data-unidad="dias">{{ intdiv((int) $resto, 1440) }}</strong><span>días</span></div>
            <div><strong data-unidad="horas">{{ intdiv((int) $resto, 60) % 24 }}</strong><span>horas</span></div>
            <div><strong data-unidad="minutos">{{ (int) $resto % 60 }}</strong><span>minutos</span></div>
        </div>
        @if ($enlace ?? true)
            <a href="{{ route('web.semana-santa') }}" class="web-enlace">Horario e itinerario</a>
        @endif
    </div>
</section>
