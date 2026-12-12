<?php

namespace App\Services;

use App\DAO\Contracts\EnserDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\EventoDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DTO\FiltroMovimientos;
use App\Models\AnioCofrade;
use App\Models\Donativo;

class MemoriaAnualService
{
    public const SECCIONES = [
        'censo' => 'Censo de hermanos',
        'junta' => 'Junta de gobierno',
        'reuniones' => 'Cabildos y juntas',
        'cultos' => 'Cultos y actos',
        'estacion' => 'Estación de penitencia',
        'caridad' => 'Caridad',
        'bienhechores' => 'Bienhechores',
        'patrimonio' => 'Patrimonio',
        'cuentas' => 'Cuentas',
    ];

    public function __construct(
        private readonly EstadisticasHermanosService $estadisticas,
        private readonly ActaService $actas,
        private readonly ReunionDaoInterface $reuniones,
        private readonly EventoDaoInterface $eventos,
        private readonly EstacionDaoInterface $estaciones,
        private readonly CaridadService $caridad,
        private readonly DonativoService $donativos,
        private readonly EnserDaoInterface $enseres,
        private readonly MovimientoDaoInterface $movimientos,
    ) {}

    /**
     * @param  list<string>  $secciones
     * @return array<string, mixed>
     */
    public function datos(AnioCofrade $anio, array $secciones): array
    {
        $desde = $anio->fechaInicio()->startOfDay();
        $hasta = $anio->fechaFin()->endOfDay();
        $datos = [];

        foreach (array_intersect(array_keys(self::SECCIONES), $secciones) as $seccion) {
            $datos[$seccion] = match ($seccion) {
                'censo' => collect($this->estadisticas->resumen()['anios'])->firstWhere('anio_inicio', $anio->anio_inicio),
                'junta' => $this->actas->miembrosJunta($anio),
                'reuniones' => $this->reuniones->entre($desde, $hasta),
                'cultos' => $this->eventos->entre($desde, $hasta),
                'estacion' => ($estacion = $this->estaciones->deAnio($anio)) === null ? null : ['estacion' => $estacion, 'resumen' => $this->estaciones->resumen($estacion)],
                'caridad' => $this->caridad->resumen($this->caridad->deAnio($anio)),
                'bienhechores' => $this->donativos->deAnio($anio)->sortBy('fecha')->values()->map(fn (Donativo $d) => [
                    'nombre' => $d->nombrePublico(),
                    'concepto' => $d->concepto,
                    'destino' => $d->destino,
                ])->all(),
                'patrimonio' => $this->enseres->adquiridosEntre($desde, $hasta),
                'cuentas' => [
                    'totales' => $this->movimientos->totales(new FiltroMovimientos(anioCofradeId: $anio->id)),
                    'categorias' => $this->movimientos->totalesPorCategoria(new FiltroMovimientos(anioCofradeId: $anio->id)),
                ],
            };
        }

        return $datos;
    }
}
