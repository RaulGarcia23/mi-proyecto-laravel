<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anios_cofrades', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('anio_inicio')->unique();
            $table->boolean('actual')->default(false);
            $table->timestamps();
        });

        Schema::create('tronos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->timestamps();
        });

        Schema::create('causas_baja', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->timestamps();
        });

        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150)->unique();
            $table->decimal('orden', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('entidades_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('localidad', 150)->nullable();
            $table->string('entidad', 4)->nullable();
            $table->string('sucursal', 4)->nullable();
            $table->timestamps();
        });

        Schema::create('importes_cuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->unique()->constrained('anios_cofrades')->restrictOnDelete();
            $table->decimal('importe_mayor', 8, 2);
            $table->decimal('importe_menor', 8, 2);
            $table->unsignedTinyInteger('edad_mayoria')->default(18);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importes_cuota');
        Schema::dropIfExists('entidades_pago');
        Schema::dropIfExists('cargos');
        Schema::dropIfExists('causas_baja');
        Schema::dropIfExists('tronos');
        Schema::dropIfExists('anios_cofrades');
    }
};
