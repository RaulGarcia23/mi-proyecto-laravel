<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reuniones', function (Blueprint $table) {
            $table->string('tipo', 30)->default('cabildo_ordinario')->after('anio_cofrade_id');
            $table->time('hora_primera')->nullable()->after('fecha');
            $table->time('hora_segunda')->nullable()->after('hora_primera');
            $table->string('convocatoria_celebrada', 10)->nullable()->after('hora_segunda');
            $table->time('hora_inicio')->nullable()->after('convocatoria_celebrada');
            $table->time('hora_fin')->nullable()->after('hora_inicio');
            $table->string('preside', 150)->nullable()->after('lugar');
            $table->string('secretario', 150)->nullable()->after('preside');
            $table->unsignedInteger('numero_acta')->nullable()->after('secretario');
            $table->string('estado_acta', 15)->default('borrador')->after('numero_acta');
            $table->date('fecha_aprobacion')->nullable()->after('estado_acta');
        });

        Schema::create('reunion_puntos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_id')->constrained('reuniones')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->string('titulo', 255);
            $table->text('desarrollo')->nullable();
            $table->text('acuerdo')->nullable();
            $table->timestamps();

            $table->index(['reunion_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reunion_puntos');

        Schema::table('reuniones', function (Blueprint $table) {
            $table->dropColumn([
                'tipo', 'hora_primera', 'hora_segunda', 'convocatoria_celebrada', 'hora_inicio', 'hora_fin',
                'preside', 'secretario', 'numero_acta', 'estado_acta', 'fecha_aprobacion',
            ]);
        });
    }
};
