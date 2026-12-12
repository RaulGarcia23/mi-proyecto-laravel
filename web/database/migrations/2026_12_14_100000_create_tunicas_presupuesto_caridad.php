<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tunicas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('talla', 20);
            $table->string('tipo', 60)->nullable();
            $table->string('estado', 20)->default('buena');
            $table->string('observaciones', 500)->nullable();
            $table->timestamps();

            $table->index('talla');
        });

        Schema::create('prestamos_tunica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tunica_id')->constrained('tunicas')->cascadeOnDelete();
            $table->foreignId('hermano_id')->constrained('hermanos');
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->date('fecha_entrega');
            $table->decimal('fianza', 8, 2)->default(0);
            $table->date('fecha_devolucion')->nullable();
            $table->boolean('fianza_devuelta')->default(false);
            $table->string('observaciones', 500)->nullable();
            $table->timestamps();

            $table->index(['tunica_id', 'fecha_devolucion']);
            $table->index('hermano_id');
        });

        Schema::create('partidas_presupuesto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->foreignId('categoria_id')->constrained('categorias_movimiento')->cascadeOnDelete();
            $table->decimal('importe', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['anio_cofrade_id', 'categoria_id']);
        });

        Schema::create('ayudas', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->string('tipo', 20);
            $table->string('destinatario', 150);
            $table->string('entidad', 150)->nullable();
            $table->decimal('importe', 10, 2)->nullable();
            $table->text('descripcion')->nullable();
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->timestamps();

            $table->index(['anio_cofrade_id', 'fecha']);
        });

        Schema::create('duplicados_descartados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hermano_a_id')->constrained('hermanos')->cascadeOnDelete();
            $table->foreignId('hermano_b_id')->constrained('hermanos')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['hermano_a_id', 'hermano_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duplicados_descartados');
        Schema::dropIfExists('ayudas');
        Schema::dropIfExists('partidas_presupuesto');
        Schema::dropIfExists('prestamos_tunica');
        Schema::dropIfExists('tunicas');
    }
};
