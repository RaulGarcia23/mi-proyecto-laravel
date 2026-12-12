<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $filas = DB::table('ajustes')->where('valor', 'like', '%sacramental%')->get(['clave', 'valor']);
        foreach ($filas as $fila) {
            $valor = (string) preg_replace('/\b(hermandad)\s+sacramental\b/iu', '$1', (string) $fila->valor);
            DB::table('ajustes')->where('clave', $fila->clave)->update(['valor' => $valor, 'updated_at' => now()]);
        }

        Cache::forget('ajustes');
    }

    public function down(): void {}
};
