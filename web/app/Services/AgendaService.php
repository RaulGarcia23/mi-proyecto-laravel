<?php

namespace App\Services;

use App\DAO\Contracts\AnioCofradeDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\EventoDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DAO\Contracts\UsuarioDaoInterface;
use App\Models\Evento;
use App\Models\Reunion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as ColeccionBase;
use Illuminate\Support\Str;

/**
 * @phpstan-type Elemento array{id: string, titulo: string, tipo: string, color: string, inicio: Carbon, fin: ?Carbon, todo_el_dia: bool, lugar: ?string, descripcion: ?string, url: ?string, evento: ?Evento}
 */
class AgendaService
{
    public function __construct(
        private readonly EventoDaoInterface $eventos,
        private readonly ReunionDaoInterface $reuniones,
        private readonly EstacionDaoInterface $estaciones,
        private readonly AnioCofradeService $anios,
        private readonly AnioCofradeDaoInterface $aniosDao,
        private readonly UsuarioDaoInterface $usuarios,
    ) {}

    public function obtener(int $id): Evento
    {
        return $this->eventos->obtenerPorId($id);
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Evento
    {
        return $this->eventos->crear($this->preparar($datos));
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Evento $evento, array $datos): Evento
    {
        return $this->eventos->actualizar($evento, $this->preparar($datos));
    }

    public function eliminar(Evento $evento): void
    {
        $this->eventos->eliminar($evento);
    }

    /** @return ColeccionBase<int, Elemento> */
    public function entre(Carbon $desde, Carbon $hasta): ColeccionBase
    {
        $elementos = $this->eventos->entre($desde, $hasta)->toBase()->map(fn (Evento $e) => [
            'id' => 'evento-'.$e->id,
            'titulo' => $e->titulo,
            'tipo' => Evento::TIPOS[$e->tipo] ?? $e->tipo,
            'color' => Evento::COLORES[$e->tipo] ?? 'secondary',
            'inicio' => $e->inicio,
            'fin' => $e->fin,
            'todo_el_dia' => $e->todo_el_dia,
            'lugar' => $e->lugar,
            'descripcion' => $e->descripcion,
            'url' => null,
            'evento' => $e,
        ]);

        $reuniones = $this->reuniones->entre($desde, $hasta)->toBase()->map(function (Reunion $r) {
            $hora = $r->hora('hora_primera');

            return [
                'id' => 'reunion-'.$r->id,
                'titulo' => $r->titulo,
                'tipo' => $r->tipoNombre(),
                'color' => in_array($r->tipo, ['ensayo', 'iguala'], true) ? 'warning' : 'info',
                'inicio' => $hora ? $r->fecha->copy()->setTimeFromTimeString($hora) : $r->fecha->copy(),
                'fin' => null,
                'todo_el_dia' => $hora === null,
                'lugar' => $r->lugar,
                'descripcion' => null,
                'url' => route('reuniones.show', $r->id),
                'evento' => null,
            ];
        });

        $estaciones = collect();
        $anios = array_unique([$this->anios->anioInicioParaFecha($desde), $this->anios->anioInicioParaFecha($hasta)]);
        foreach ($anios as $anioInicio) {
            $anio = $this->aniosDao->buscarPorAnioInicio($anioInicio);
            $estacion = $anio === null ? null : $this->estaciones->deAnio($anio);
            if ($estacion?->fecha !== null && $estacion->fecha->betweenIncluded($desde->copy()->startOfDay(), $hasta->copy()->endOfDay())) {
                $hora = $estacion->hora('hora_salida');
                $estaciones->put($estacion->id, [
                    'id' => 'estacion-'.$estacion->id,
                    'titulo' => 'Estación de penitencia',
                    'tipo' => 'Procesión / salida',
                    'color' => 'danger',
                    'inicio' => $hora ? $estacion->fecha->copy()->setTimeFromTimeString($hora) : $estacion->fecha->copy(),
                    'fin' => null,
                    'todo_el_dia' => $hora === null,
                    'lugar' => null,
                    'descripcion' => null,
                    'url' => null,
                    'evento' => null,
                ]);
            }
        }

        return $elementos->concat($reuniones)->concat($estaciones->values())->sortBy(fn (array $e) => $e['inicio']->timestamp)->values();
    }

    /** @return ColeccionBase<int, Elemento> */
    public function proximos(int $dias = 30, int $limite = 6): ColeccionBase
    {
        return $this->entre(Carbon::today(), Carbon::today()->addDays($dias)->endOfDay())->take($limite)->values();
    }

    /** @return array{inicio: Carbon, semanas: list<list<Carbon>>, elementos: ColeccionBase<array-key, ColeccionBase<int, Elemento>>} */
    public function mes(int $anio, int $mes): array
    {
        $inicio = Carbon::create($anio, $mes, 1)->startOfDay();
        $desde = $inicio->copy()->startOfWeek(Carbon::MONDAY);
        $hasta = $inicio->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $semanas = [];
        for ($dia = $desde->copy(); $dia->lte($hasta); $dia->addWeek()) {
            $semana = [];
            for ($i = 0; $i < 7; $i++) {
                $semana[] = $dia->copy()->addDays($i);
            }
            $semanas[] = $semana;
        }

        return [
            'inicio' => $inicio,
            'semanas' => $semanas,
            'elementos' => $this->entre($desde, $hasta)->groupBy(fn (array $e) => $e['inicio']->toDateString()),
        ];
    }

    public function tokenCalendario(User $usuario, bool $renovar = false): string
    {
        if ($usuario->token_calendario === null || $renovar) {
            $this->usuarios->guardarTokenCalendario($usuario, Str::random(48));
        }

        return (string) $usuario->token_calendario;
    }

    public function ics(bool $soloPublicos = false): string
    {
        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Hermandad del Resucitado//Agenda//ES',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:'.$this->escapar((string) config('resucitado.nombre')),
        ];

        $elementos = $this->entre(Carbon::today()->subMonths(2), Carbon::today()->addYear());
        if ($soloPublicos) {
            $elementos = $elementos->filter(fn (array $e) => $e['evento']?->publico === true || str_starts_with($e['id'], 'estacion-'));
        }

        foreach ($elementos as $e) {
            $lineas[] = 'BEGIN:VEVENT';
            $lineas[] = 'UID:'.$e['id'].'@resucitado';
            $lineas[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
            if ($e['todo_el_dia']) {
                $lineas[] = 'DTSTART;VALUE=DATE:'.$e['inicio']->format('Ymd');
                $lineas[] = 'DTEND;VALUE=DATE:'.($e['fin'] ?? $e['inicio'])->copy()->addDay()->format('Ymd');
            } else {
                $lineas[] = 'DTSTART:'.$e['inicio']->copy()->utc()->format('Ymd\THis\Z');
                $lineas[] = 'DTEND:'.($e['fin'] ?? $e['inicio']->copy()->addHour())->copy()->utc()->format('Ymd\THis\Z');
            }
            $lineas[] = 'SUMMARY:'.$this->escapar($e['titulo']);
            if ($e['lugar']) {
                $lineas[] = 'LOCATION:'.$this->escapar($e['lugar']);
            }
            if ($e['descripcion']) {
                $lineas[] = 'DESCRIPTION:'.$this->escapar($e['descripcion']);
            }
            $lineas[] = 'END:VEVENT';
        }

        $lineas[] = 'END:VCALENDAR';

        return implode("\r\n", $lineas)."\r\n";
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function preparar(array $datos): array
    {
        $todoElDia = (bool) ($datos['todo_el_dia'] ?? false);
        $inicio = Carbon::parse($datos['fecha'].' '.($todoElDia ? '00:00' : ($datos['hora_inicio'] ?? '00:00')));
        $fin = null;
        if (! empty($datos['fecha_fin']) || (! $todoElDia && ! empty($datos['hora_fin']))) {
            $fin = Carbon::parse(($datos['fecha_fin'] ?? $datos['fecha']).' '.($todoElDia ? '00:00' : ($datos['hora_fin'] ?? '23:59')));
        }

        return [
            'titulo' => $datos['titulo'],
            'tipo' => $datos['tipo'],
            'inicio' => $inicio,
            'fin' => $fin !== null && $fin->gt($inicio) ? $fin : null,
            'todo_el_dia' => $todoElDia,
            'lugar' => $datos['lugar'] ?? null,
            'descripcion' => $datos['descripcion'] ?? null,
            'publico' => (bool) ($datos['publico'] ?? false),
        ];
    }

    private function escapar(string $texto): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\\;', '\\,', '\\n', '\\n'], $texto);
    }
}
