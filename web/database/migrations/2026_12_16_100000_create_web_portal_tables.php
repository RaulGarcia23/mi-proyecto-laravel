<?php

use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('noticias', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->string('slug', 170)->unique();
            $table->string('resumen', 300)->nullable();
            $table->text('cuerpo');
            $table->string('imagen')->nullable();
            $table->boolean('publicada')->default(false);
            $table->boolean('destacada')->default(false);
            $table->dateTime('publicada_en')->nullable();
            $table->timestamps();

            $table->index(['publicada', 'publicada_en']);
        });

        Schema::create('titulares', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('subtitulo', 150)->nullable();
            $table->string('autor', 150)->nullable();
            $table->string('fecha_hechura', 60)->nullable();
            $table->text('descripcion')->nullable();
            $table->string('imagen')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('cuentas_portal', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamp('ultimo_acceso_en')->nullable();
            $table->timestamps();
        });

        Schema::create('cuentas_portal_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('solicitudes_papeleta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estacion_id')->constrained('estaciones')->cascadeOnDelete();
            $table->foreignId('hermano_id')->constrained('hermanos')->cascadeOnDelete();
            $table->foreignId('sitio_cortejo_id')->constrained('sitios_cortejo');
            $table->foreignId('trono_id')->nullable()->constrained('tronos')->nullOnDelete();
            $table->string('observaciones', 255)->nullable();
            $table->string('estado', 15)->default('pendiente');
            $table->string('motivo', 255)->nullable();
            $table->foreignId('papeleta_id')->nullable()->constrained('papeletas')->nullOnDelete();
            $table->timestamps();

            $table->unique(['estacion_id', 'hermano_id']);
            $table->index(['estacion_id', 'estado']);
        });

        Schema::table('eventos', function (Blueprint $table) {
            $table->boolean('publico')->default(false)->after('descripcion');
        });
        DB::table('eventos')->whereIn('tipo', ['culto', 'procesion', 'convivencia', 'caridad'])->update(['publico' => true]);

        Schema::table('enseres', function (Blueprint $table) {
            $table->boolean('visible_web')->default(false)->after('foto');
        });

        Schema::table('sitios_cortejo', function (Blueprint $table) {
            $table->boolean('solicitable')->default(true)->after('requiere_paso');
        });
        DB::table('sitios_cortejo')->whereIn('nombre', ['Diputado de tramo', 'Capataz / contraguía', 'Presidencia'])->update(['solicitable' => false]);

        Schema::table('estaciones', function (Blueprint $table) {
            $table->date('solicitudes_desde')->nullable()->after('observaciones');
            $table->date('solicitudes_hasta')->nullable()->after('solicitudes_desde');
        });

        (new RolesPermisosSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('estaciones', function (Blueprint $table) {
            $table->dropColumn(['solicitudes_desde', 'solicitudes_hasta']);
        });
        Schema::table('sitios_cortejo', function (Blueprint $table) {
            $table->dropColumn('solicitable');
        });
        Schema::table('enseres', function (Blueprint $table) {
            $table->dropColumn('visible_web');
        });
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn('publico');
        });

        Schema::dropIfExists('solicitudes_papeleta');
        Schema::dropIfExists('cuentas_portal_tokens');
        Schema::dropIfExists('cuentas_portal');
        Schema::dropIfExists('titulares');
        Schema::dropIfExists('noticias');
    }
};
