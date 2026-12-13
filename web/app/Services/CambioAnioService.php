<?php

namespace App\Services;

use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DAO\Contracts\PresupuestoDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\Models\AnioCofrade;

class CambioAnioService
{
    public function __construct(
        private readonly ImporteCuotaDaoInterface $importes,
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly JuntaService $junta,
        private readonly PresupuestoDaoInterface $presupuestos,
        private readonly EstacionDaoInterface $estaciones,
        private readonly CopiaSeguridadService $copias,
    ) {}

    /** @return list<array{titulo: string, descripcion: string, icono: string, url: string, hecho: bool}> */
    public function tareas(AnioCofrade $anio): array
    {
        $estacion = $this->estaciones->deAnio($anio);
        $recibos = array_sum(array_column($this->recibos->resumenPorEstado($anio->id), 'recibos'));
        $copia = $this->copias->ultimaCopia();
        $id = ['anio_cofrade_id' => $anio->id];

        return [
            $this->tarea("{$anio->nombre} es el año cofrade actual", 'Márcalo como actual en el catálogo de años; es el que sale por defecto en toda la gestión.', 'calendar-check',
                route('catalogos.listar', 'anios'), $anio->actual),
            $this->tarea('Importe de la cuota', 'Cuota de mayores y de menores de este año (si no, se siguen usando las del año anterior).', 'currency-euro',
                route('cuotas.index', $id), $this->importes->vigentePara($anio)?->anio_cofrade_id === $anio->id),
            $this->tarea('Recibos generados', 'Crea los recibos de todos los hermanos activos para controlar quién ha pagado.', 'receipt',
                route('cuotas.cobro', $id), $recibos > 0),
            $this->tarea('Junta directiva del año', 'Copia los cargos del año anterior y cambia lo que haga falta. Firman actas y certificados.', 'award',
                route('junta.index', $id), $this->junta->deAnio($anio)->isNotEmpty()),
            $this->tarea('Presupuesto', 'Previsión de ingresos y gastos; puedes partir de lo real del año anterior.', 'clipboard-data',
                route('tesoreria.presupuesto', $id + ['editar' => 1]), $this->presupuestos->deAnio($anio->id) !== []),
            $this->tarea('Fecha de la estación de penitencia', 'Día y horas de salida y entrada; salen en la web y en la papeleta.', 'calendar-event',
                route('papeletas.index', $id), $estacion?->fecha !== null),
            $this->tarea('Plazo para pedir la papeleta', 'Fechas en las que los hermanos pueden pedir su papeleta desde la zona de hermanos.', 'ticket-perforated',
                route('papeletas.index', $id), $estacion?->solicitudes_desde !== null),
            $this->tarea('Copia de seguridad reciente', 'Haz una copia antes de empezar el año y guárdala fuera del ordenador.', 'cloud-download',
                route('copias.index'), $copia !== null && $copia->gte(now()->subDays(30))),
        ];
    }

    /** @return array{titulo: string, descripcion: string, icono: string, url: string, hecho: bool} */
    private function tarea(string $titulo, string $descripcion, string $icono, string $url, bool $hecho): array
    {
        return compact('titulo', 'descripcion', 'icono', 'url', 'hecho');
    }
}
