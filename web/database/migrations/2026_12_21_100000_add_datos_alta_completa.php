<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['hermanos', 'solicitudes_alta'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->string('telefono_fijo', 20)->nullable()->after('telefono');
                $table->string('bautismo_parroquia', 150)->nullable();
                $table->date('bautismo_fecha')->nullable();
                $table->string('bautismo_libro', 20)->nullable();
                $table->string('bautismo_folio', 20)->nullable();
                $table->string('bautismo_numero', 20)->nullable();
            });
        }

        Schema::table('solicitudes_alta', function (Blueprint $table) {
            $table->string('iban', 34)->nullable();
            $table->string('titular_nombre', 150)->nullable();
            $table->string('password')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_alta', function (Blueprint $table) {
            $table->dropColumn(['iban', 'titular_nombre', 'password']);
        });

        foreach (['hermanos', 'solicitudes_alta'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn(['telefono_fijo', 'bautismo_parroquia', 'bautismo_fecha', 'bautismo_libro', 'bautismo_folio', 'bautismo_numero']);
            });
        }
    }
};
