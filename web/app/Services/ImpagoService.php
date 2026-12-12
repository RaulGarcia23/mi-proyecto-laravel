<?php

namespace App\Services;

use App\DAO\Contracts\CausaBajaDaoInterface;
use App\DAO\Contracts\ReciboCuotaDaoInterface;
use App\DTO\Etiqueta;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\CausaBaja;
use App\Models\Hermano;
use App\Models\ReciboCuota;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImpagoService
{
    public function __construct(
        private readonly CobroCuotasService $cobros,
        private readonly HermanoService $hermanos,
        private readonly ReciboCuotaDaoInterface $recibos,
        private readonly CausaBajaDaoInterface $causas,
        private readonly EtiquetaService $etiquetas,
    ) {}

    /** @return Collection<int, array{hermano: Hermano, recibos: Collection<int, ReciboCuota>, total: float, anios: int}> */
    public function morosos(?AnioCofrade $sinPendientesDe, int $minimoAnios = 1): Collection
    {
        return $this->cobros->morosos($sinPendientesDe)
            ->map(fn (array $m) => $m + ['anios' => $m['recibos']->pluck('anio_cofrade_id')->unique()->count()])
            ->filter(fn (array $m) => $m['anios'] >= $minimoAnios)
            ->values();
    }

    public function causaSugerida(): ?int
    {
        return $this->causas->todos()
            ->first(fn (CausaBaja $c) => preg_match('/impag|pago|cuota/', Str::lower(Str::ascii($c->nombre))) === 1)
            ?->id;
    }

    /**
     * @param  list<int>  $hermanoIds
     * @return list<array{hermano: Hermano, destinatario: Etiqueta, recibos: Collection<int, ReciboCuota>, total: float}>
     */
    public function cartas(array $hermanoIds): array
    {
        $cartas = [];
        foreach ($this->morosos(null) as $moroso) {
            if (in_array($moroso['hermano']->id, $hermanoIds, true)) {
                $cartas[] = [
                    'hermano' => $moroso['hermano'],
                    'destinatario' => $this->etiquetas->deHermano($moroso['hermano']),
                    'recibos' => $moroso['recibos'],
                    'total' => $moroso['total'],
                ];
            }
        }

        if ($cartas === []) {
            throw new ReglaNegocioException('Ninguno de los hermanos marcados tiene recibos pendientes.');
        }

        return $cartas;
    }

    /** @param list<int> $hermanoIds */
    public function darDeBaja(array $hermanoIds, Carbon $fecha, int $causaId, bool $anularRecibos): int
    {
        return DB::transaction(function () use ($hermanoIds, $fecha, $causaId, $anularRecibos) {
            $total = 0;
            foreach (array_unique($hermanoIds) as $id) {
                $hermano = $this->hermanos->obtener($id);
                if ($hermano->baja) {
                    continue;
                }
                $this->hermanos->darDeBaja($hermano, $fecha, $causaId);
                if ($anularRecibos) {
                    $this->recibos->anularPendientesDeHermano($hermano->id, 'Anulado por baja por impago el '.$fecha->format('d/m/Y'));
                }
                $total++;
            }

            return $total;
        });
    }
}
