<?php

namespace App\DAO\Eloquent;

use App\DAO\Contracts\DuplicadoDaoInterface;
use App\Models\DuplicadoDescartado;
use App\Models\Hermano;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DuplicadoDao implements DuplicadoDaoInterface
{
    private const TABLAS = [
        'recibos' => 'Recibos de cuota',
        'papeletas' => 'Papeletas de sitio',
        'solicitudes_papeleta' => 'Solicitudes de papeleta',
        'reunion_asistentes' => 'Asistencias a reuniones',
        'junta_directiva' => 'Cargos en la junta',
        'talonarios' => 'Talonarios de lotería',
        'prestamos_tunica' => 'Préstamos de túnica',
        'donativos' => 'Donativos',
    ];

    private const PRIORIDAD_RECIBO = ['cobrado' => 4, 'devuelto' => 3, 'pendiente' => 2, 'anulado' => 1];

    public function candidatos(): Collection
    {
        return Hermano::query()
            ->with(['anioAlta', 'causaBaja'])
            ->whereNull('anonimizado_en')
            ->orderBy('numero')
            ->get();
    }

    public function descartados(): array
    {
        return DuplicadoDescartado::query()
            ->get(['hermano_a_id', 'hermano_b_id'])
            ->map(fn (DuplicadoDescartado $d) => $d->hermano_a_id.'-'.$d->hermano_b_id)
            ->values()
            ->all();
    }

    public function descartar(int $idA, int $idB): void
    {
        DuplicadoDescartado::query()->firstOrCreate(['hermano_a_id' => min($idA, $idB), 'hermano_b_id' => max($idA, $idB)]);
    }

    public function descartes(): Collection
    {
        return DuplicadoDescartado::query()->with(['hermanoA', 'hermanoB'])->latest('id')->get();
    }

    public function quitarDescarte(int $id): void
    {
        DuplicadoDescartado::query()->whereKey($id)->delete();
    }

    public function referencias(Hermano $hermano): array
    {
        $total = [];
        foreach (self::TABLAS as $tabla => $nombre) {
            $filas = DB::table($tabla)->where('hermano_id', $hermano->id)->count();
            if ($filas > 0) {
                $total[$nombre] = $filas;
            }
        }

        return $total;
    }

    public function moverReferencias(Hermano $principal, Hermano $secundario): array
    {
        $movidas = [];
        $mover = function (string $tabla, ?string $columnaUnica = null) use ($principal, $secundario, &$movidas): void {
            if ($columnaUnica !== null) {
                DB::table($tabla)
                    ->where('hermano_id', $secundario->id)
                    ->whereIn($columnaUnica, DB::table($tabla)->select($columnaUnica)->where('hermano_id', $principal->id))
                    ->delete();
            }
            $filas = DB::table($tabla)->where('hermano_id', $secundario->id)->update(['hermano_id' => $principal->id]);
            if ($filas > 0) {
                $movidas[self::TABLAS[$tabla]] = $filas;
            }
        };

        $this->resolverRecibosDuplicados($principal, $secundario);
        $mover('recibos', 'anio_cofrade_id');
        $mover('papeletas', 'estacion_id');
        $mover('solicitudes_papeleta', 'estacion_id');
        $mover('reunion_asistentes', 'reunion_id');
        $mover('junta_directiva');
        $mover('talonarios');
        $mover('prestamos_tunica');
        $mover('donativos');

        DB::table('duplicados_descartados')
            ->where('hermano_a_id', $secundario->id)
            ->orWhere('hermano_b_id', $secundario->id)
            ->delete();

        return $movidas;
    }

    private function resolverRecibosDuplicados(Hermano $principal, Hermano $secundario): void
    {
        $delPrincipal = DB::table('recibos')->where('hermano_id', $principal->id)->get(['id', 'anio_cofrade_id', 'estado'])->keyBy('anio_cofrade_id');
        foreach (DB::table('recibos')->where('hermano_id', $secundario->id)->get(['id', 'anio_cofrade_id', 'estado']) as $recibo) {
            $propio = $delPrincipal->get($recibo->anio_cofrade_id);
            if ($propio !== null && (self::PRIORIDAD_RECIBO[$recibo->estado] ?? 0) > (self::PRIORIDAD_RECIBO[$propio->estado] ?? 0)) {
                DB::table('recibos')->where('id', $propio->id)->delete();
            }
        }
    }
}
