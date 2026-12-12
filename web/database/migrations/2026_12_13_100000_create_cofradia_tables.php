<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitios_cortejo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->decimal('precio', 8, 2)->default(0);
            $table->unsignedInteger('plazas')->nullable();
            $table->boolean('requiere_paso')->default(false);
            $table->decimal('orden', 6, 2)->default(0);
            $table->timestamps();
        });

        $ahora = now();
        $sitios = [
            ['Cruz de guía', 1, false], ['Farol de cruz de guía', 2, false], ['Diputado de tramo', 3, true],
            ['Insignia', 4, true], ['Vara', 5, true], ['Bocina', 6, true], ['Cirio', 7, true],
            ['Penitente con cruz', 8, true], ['Monaguillo', 9, true], ['Acólito', 10, true],
            ['Capataz / contraguía', 11, true], ['Costalero/a', 12, true], ['Presidencia', 13, true], ['Mantilla', 14, true],
        ];
        DB::table('sitios_cortejo')->insert(array_map(fn (array $s) => [
            'nombre' => $s[0], 'orden' => $s[1], 'requiere_paso' => $s[2], 'precio' => 0, 'created_at' => $ahora, 'updated_at' => $ahora,
        ], $sitios));

        Schema::create('estaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_cofrade_id')->unique()->constrained('anios_cofrades');
            $table->date('fecha')->nullable();
            $table->time('hora_salida')->nullable();
            $table->time('hora_entrada')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('papeletas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estacion_id')->constrained('estaciones')->cascadeOnDelete();
            $table->foreignId('hermano_id')->constrained('hermanos');
            $table->foreignId('sitio_cortejo_id')->constrained('sitios_cortejo');
            $table->foreignId('trono_id')->nullable()->constrained('tronos');
            $table->unsignedSmallInteger('tramo')->nullable();
            $table->unsignedInteger('numero');
            $table->decimal('importe', 8, 2)->default(0);
            $table->boolean('pagada')->default(false);
            $table->date('fecha_pago')->nullable();
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();

            $table->unique(['estacion_id', 'hermano_id']);
            $table->unique(['estacion_id', 'numero']);
        });

        Schema::create('sorteos_loteria', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->date('fecha_sorteo')->nullable();
            $table->string('numeros', 100)->nullable();
            $table->decimal('precio', 8, 2);
            $table->decimal('donativo', 8, 2)->default(0);
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('talonarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sorteo_loteria_id')->constrained('sorteos_loteria')->cascadeOnDelete();
            $table->unsignedInteger('numero');
            $table->unsignedInteger('participaciones');
            $table->foreignId('hermano_id')->nullable()->constrained('hermanos')->nullOnDelete();
            $table->string('responsable', 150)->nullable();
            $table->date('fecha_entrega')->nullable();
            $table->unsignedInteger('devueltas')->default(0);
            $table->decimal('liquidado', 10, 2)->default(0);
            $table->date('fecha_liquidacion')->nullable();
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();

            $table->unique(['sorteo_loteria_id', 'numero']);
        });

        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->string('tipo', 20)->default('culto');
            $table->dateTime('inicio');
            $table->dateTime('fin')->nullable();
            $table->boolean('todo_el_dia')->default(false);
            $table->string('lugar', 150)->nullable();
            $table->text('descripcion')->nullable();
            $table->timestamps();

            $table->index('inicio');
        });

        Schema::table('hermanos', function (Blueprint $table) {
            $table->unsignedSmallInteger('altura_cm')->nullable()->after('trono_id');
            $table->unsignedTinyInteger('trabajadera')->nullable()->after('altura_cm');
            $table->string('puesto_costalero', 30)->nullable()->after('trabajadera');
            $table->date('consentimiento_fecha')->nullable()->after('observaciones');
            $table->boolean('consentimiento_imagen')->default(false)->after('consentimiento_fecha');
            $table->boolean('consentimiento_comunicaciones')->default(false)->after('consentimiento_imagen');
            $table->timestamp('anonimizado_en')->nullable()->after('consentimiento_comunicaciones');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('token_calendario', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['token_calendario']);
            $table->dropColumn('token_calendario');
        });

        Schema::table('hermanos', function (Blueprint $table) {
            $table->dropColumn(['altura_cm', 'trabajadera', 'puesto_costalero', 'consentimiento_fecha', 'consentimiento_imagen', 'consentimiento_comunicaciones', 'anonimizado_en']);
        });

        Schema::dropIfExists('eventos');
        Schema::dropIfExists('talonarios');
        Schema::dropIfExists('sorteos_loteria');
        Schema::dropIfExists('papeletas');
        Schema::dropIfExists('estaciones');
        Schema::dropIfExists('sitios_cortejo');
    }
};
