<?php

namespace App\Services;

use App\DAO\Contracts\ActividadDaoInterface;
use App\DAO\Contracts\DonativoDaoInterface;
use App\DAO\Contracts\EstacionDaoInterface;
use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\DAO\Contracts\SorteoLoteriaDaoInterface;
use App\DAO\Contracts\TunicaDaoInterface;
use App\Exceptions\ReglaNegocioException;
use App\Models\Hermano;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProteccionDatosService
{
    public const ANIOS_CONSERVACION = 5;

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly EstacionDaoInterface $estaciones,
        private readonly ReunionDaoInterface $reuniones,
        private readonly SorteoLoteriaDaoInterface $loteria,
        private readonly ActividadDaoInterface $actividad,
        private readonly TunicaDaoInterface $tunicas,
        private readonly DonativoDaoInterface $donativos,
    ) {}

    /** @return array<string, mixed> */
    public function informe(Hermano $hermano): array
    {
        return [
            'hermano' => $hermano,
            'recibos' => $this->recibos->deHermano($hermano->id),
            'papeletas' => $this->estaciones->papeletasDeHermano($hermano->id),
            'reuniones' => $this->reuniones->asistidasPor($hermano->id),
            'talonarios' => $this->loteria->talonariosDeHermano($hermano->id),
            'tunicas' => $this->tunicas->prestamosDeHermano($hermano->id),
            'donativos' => $this->donativos->deHermano($hermano->id),
            'historial' => $this->actividad->deSujeto($hermano, 500),
        ];
    }

    public function anonimizar(Hermano $hermano): void
    {
        if (! $hermano->baja) {
            throw new ReglaNegocioException('Solo se pueden anonimizar hermanos dados de baja.');
        }
        if ($hermano->anonimizado_en !== null) {
            throw new ReglaNegocioException('Este hermano ya está anonimizado.');
        }

        DB::transaction(function () use ($hermano) {
            $this->hermanos->anonimizar($hermano);
            $this->actividad->borrarDeSujeto($hermano);
        });
    }

    /** @return Collection<int, Hermano> */
    public function anonimizables(int $anios = self::ANIOS_CONSERVACION): Collection
    {
        return $this->hermanos->bajasAnonimizables(Carbon::today()->subYears($anios));
    }

    public function anonimizarBajasAntiguas(int $anios = self::ANIOS_CONSERVACION): int
    {
        $total = 0;
        foreach ($this->anonimizables($anios) as $hermano) {
            $this->anonimizar($hermano);
            $total++;
        }

        return $total;
    }

    /** @return array{sin_consentimiento: int, con_imagen: int, con_comunicaciones: int, anonimizados: int} */
    public function contadores(): array
    {
        return $this->hermanos->contadoresProteccionDatos();
    }
}
