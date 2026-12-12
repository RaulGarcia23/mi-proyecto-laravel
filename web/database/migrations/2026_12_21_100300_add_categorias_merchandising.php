<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CATEGORIAS = [
        'Venta de merchandising' => 'ingreso',
        'Compra de merchandising' => 'gasto',
    ];

    public function up(): void
    {
        foreach (self::CATEGORIAS as $nombre => $tipo) {
            if (DB::table('categorias_movimiento')->where('nombre', $nombre)->doesntExist()) {
                DB::table('categorias_movimiento')->insert(['nombre' => $nombre, 'tipo' => $tipo, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::CATEGORIAS) as $nombre) {
            if (DB::table('movimientos')->whereIn('categoria_id', DB::table('categorias_movimiento')->where('nombre', $nombre)->select('id'))->doesntExist()) {
                DB::table('categorias_movimiento')->where('nombre', $nombre)->delete();
            }
        }
    }
};
