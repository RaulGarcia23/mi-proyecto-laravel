<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hermanos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero')->unique();
            $table->string('nombre', 100);
            $table->string('apellido1', 100);
            $table->string('apellido2', 100)->nullable();
            $table->string('dni', 9)->nullable()->index();
            $table->char('sexo', 1);
            $table->date('fecha_nacimiento')->nullable();
            $table->string('email')->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('domicilio');
            $table->string('codigo_postal', 5)->nullable();
            $table->string('localidad', 100);
            $table->string('provincia', 100);
            $table->string('cabeza_familia')->nullable()->index();
            $table->foreignId('entidad_pago_id')->nullable()->constrained('entidades_pago')->restrictOnDelete();
            $table->string('iban', 34)->nullable();
            $table->string('bic', 11)->nullable();
            $table->string('titular_dni', 9)->nullable();
            $table->boolean('costalero')->default(false);
            $table->foreignId('trono_id')->nullable()->constrained('tronos')->restrictOnDelete();
            $table->foreignId('anio_alta_id')->constrained('anios_cofrades')->restrictOnDelete();
            $table->date('fecha_alta')->nullable();
            $table->boolean('baja')->default(false)->index();
            $table->date('fecha_baja')->nullable();
            $table->foreignId('causa_baja_id')->nullable()->constrained('causas_baja')->restrictOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['apellido1', 'apellido2', 'nombre']);
        });

        Schema::create('junta_directiva', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades')->restrictOnDelete();
            $table->foreignId('cargo_id')->constrained('cargos')->restrictOnDelete();
            $table->foreignId('hermano_id')->nullable()->constrained('hermanos')->nullOnDelete();
            $table->string('nombre')->nullable();
            $table->string('foto')->nullable();
            $table->timestamps();

            $table->unique(['anio_cofrade_id', 'cargo_id']);
        });

        Schema::create('reuniones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades')->restrictOnDelete();
            $table->date('fecha');
            $table->string('titulo', 150);
            $table->string('lugar', 150)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('reunion_asistentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_id')->constrained('reuniones')->cascadeOnDelete();
            $table->foreignId('hermano_id')->constrained('hermanos')->restrictOnDelete();
            $table->unsignedTinyInteger('edad')->nullable();
            $table->boolean('sorteo')->default(false);
            $table->timestamps();

            $table->unique(['reunion_id', 'hermano_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reunion_asistentes');
        Schema::dropIfExists('reuniones');
        Schema::dropIfExists('junta_directiva');
        Schema::dropIfExists('hermanos');
    }
};
