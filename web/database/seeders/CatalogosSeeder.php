<?php

namespace Database\Seeders;

use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\CategoriaMovimiento;
use App\Models\CausaBaja;
use App\Models\Cuenta;
use App\Models\EntidadPago;
use App\Models\ImporteCuota;
use App\Models\Trono;
use App\Services\AnioCofradeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class CatalogosSeeder extends Seeder
{
    public const CARGOS = [
        ['Presidente/a', 1], ['Vicepresidente/a', 1.1], ['Tesorería', 2], ['Consejero/a de Tesorería', 2.1],
        ['Secretaría', 3], ['Vicesecretaría', 3.1], ['Vocalía de Culto', 4], ['Consejero/a Vocalía de Culto', 4.1],
        ['Vocalía de Caridad', 5], ['Consejero/a Vocalía de Caridad', 5.1],
        ['Vocalía de Manifestaciones Públicas', 6], ['Consejero/a Vocalía de Manifestaciones Públicas', 6.1],
        ['Prioste', 7], ['Consejero/a de Prioste', 7.1],
    ];

    public const CATEGORIAS_GASTO = [
        'Cultos', 'Cera y flores', 'Bandas de música', 'Caridad', 'Mantenimiento y limpieza',
        'Enseres y restauración', 'Suministros', 'Seguros', 'Material de oficina', 'Comisiones bancarias', 'Compra de merchandising', 'Otros gastos',
    ];

    public const CATEGORIAS_INGRESO = [
        'Cuotas de hermanos', 'Donativos', 'Lotería', 'Subvenciones', 'Papeletas de sitio', 'Actividades y eventos', 'Venta de merchandising', 'Otros ingresos',
    ];

    public function run(AnioCofradeService $anios): void
    {
        foreach (['Misterio', 'Palio'] as $trono) {
            Trono::query()->firstOrCreate(['nombre' => $trono]);
        }

        foreach (['Falta de Pago', 'Defunción', 'Voluntaria', 'Otros'] as $causa) {
            CausaBaja::query()->firstOrCreate(['nombre' => $causa]);
        }

        foreach (self::CARGOS as [$nombre, $orden]) {
            Cargo::query()->firstOrCreate(['nombre' => $nombre], ['orden' => $orden]);
        }

        if (EntidadPago::query()->doesntExist()) {
            EntidadPago::query()->create(['nombre' => 'Domicilio Particular']);
        }

        if (Cuenta::query()->doesntExist()) {
            Cuenta::query()->create(['nombre' => 'Banco', 'tipo' => 'banco', 'saldo_inicial' => 0]);
            Cuenta::query()->create(['nombre' => 'Caja', 'tipo' => 'caja', 'saldo_inicial' => 0]);
        }

        foreach (self::CATEGORIAS_GASTO as $categoria) {
            CategoriaMovimiento::query()->firstOrCreate(['nombre' => $categoria], ['tipo' => 'gasto']);
        }

        foreach (self::CATEGORIAS_INGRESO as $categoria) {
            CategoriaMovimiento::query()->firstOrCreate(['nombre' => $categoria], ['tipo' => 'ingreso']);
        }

        if (AnioCofrade::query()->doesntExist()) {
            $actual = AnioCofrade::query()->create([
                'anio_inicio' => $anios->anioInicioParaFecha(Carbon::today()),
                'actual' => true,
            ]);
            ImporteCuota::query()->create([
                'anio_cofrade_id' => $actual->id,
                'importe_mayor' => 12,
                'importe_menor' => 12,
                'edad_mayoria' => 18,
            ]);
        }
    }
}
