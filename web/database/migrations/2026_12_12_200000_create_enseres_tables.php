<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enseres', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 150);
            $table->string('categoria', 60)->nullable();
            $table->text('descripcion')->nullable();
            $table->string('ubicacion', 150)->nullable();
            $table->string('estado', 20)->default('bueno');
            $table->unsignedInteger('cantidad')->default(1);
            $table->date('fecha_adquisicion')->nullable();
            $table->decimal('valor', 10, 2)->nullable();
            $table->string('procedencia', 150)->nullable();
            $table->string('foto')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index('categoria');
        });

        Schema::create('prestamos_enseres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enser_id')->constrained('enseres')->cascadeOnDelete();
            $table->string('prestado_a', 150);
            $table->string('contacto', 150)->nullable();
            $table->date('fecha_salida');
            $table->date('fecha_prevista')->nullable();
            $table->date('fecha_devolucion')->nullable();
            $table->string('observaciones', 500)->nullable();
            $table->timestamps();

            $table->index(['enser_id', 'fecha_devolucion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestamos_enseres');
        Schema::dropIfExists('enseres');
    }
};
