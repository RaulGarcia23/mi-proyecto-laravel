<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estaciones', function (Blueprint $table) {
            $table->text('itinerario')->nullable();
        });

        Schema::create('comunicados', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->text('texto');
            $table->boolean('importante')->default(false);
            $table->date('visible_desde');
            $table->date('visible_hasta')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['visible_desde', 'visible_hasta']);
        });

        Schema::create('solicitudes_tunica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hermano_id')->constrained('hermanos')->cascadeOnDelete();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->string('talla', 20)->nullable();
            $table->unsignedSmallInteger('altura_cm')->nullable();
            $table->string('observaciones', 255)->nullable();
            $table->string('estado', 15)->default('pendiente');
            $table->timestamps();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_tunica');
        Schema::dropIfExists('comunicados');
        Schema::table('estaciones', function (Blueprint $table) {
            $table->dropColumn('itinerario');
        });
    }
};
