<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes', function (Blueprint $table) {
            $table->string('clave', 50)->primary();
            $table->text('valor')->nullable();
            $table->timestamps();
        });

        Schema::table('hermanos', function (Blueprint $table) {
            $table->string('titular_nombre', 150)->nullable()->after('titular_dni');
            $table->date('fecha_mandato')->nullable()->after('titular_nombre');
        });

        DB::table('hermanos')
            ->whereNotNull('iban')
            ->where('iban', '!=', '')
            ->update(['fecha_mandato' => DB::raw('COALESCE(fecha_alta, DATE(created_at))')]);

        Schema::create('remesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->foreignId('cuenta_id')->constrained('cuentas');
            $table->string('referencia', 35)->unique();
            $table->string('concepto', 140);
            $table->date('fecha_cobro');
            $table->string('estado', 15)->default('generada');
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('recibos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->foreignId('hermano_id')->constrained('hermanos');
            $table->string('numero', 20)->unique();
            $table->decimal('importe', 8, 2);
            $table->boolean('mayor_de_edad')->default(true);
            $table->string('forma_pago', 20);
            $table->string('estado', 15)->default('pendiente');
            $table->date('fecha_cobro')->nullable();
            $table->date('fecha_devolucion')->nullable();
            $table->string('motivo_devolucion', 10)->nullable();
            $table->foreignId('remesa_id')->nullable()->constrained('remesas')->nullOnDelete();
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();

            $table->unique(['anio_cofrade_id', 'hermano_id']);
            $table->index(['estado', 'forma_pago']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recibos');
        Schema::dropIfExists('remesas');

        Schema::table('hermanos', function (Blueprint $table) {
            $table->dropColumn(['titular_nombre', 'fecha_mandato']);
        });

        Schema::dropIfExists('ajustes');
    }
};
