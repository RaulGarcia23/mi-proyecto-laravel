<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('noticia_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('noticia_id')->constrained('noticias')->cascadeOnDelete();
            $table->string('ruta');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('solicitudes_alta', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('apellido1', 100);
            $table->string('apellido2', 100)->nullable();
            $table->string('dni', 20)->nullable();
            $table->char('sexo', 1);
            $table->date('fecha_nacimiento');
            $table->string('email')->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('domicilio');
            $table->string('codigo_postal', 5)->nullable();
            $table->string('localidad', 100);
            $table->string('provincia', 100);
            $table->string('tutor', 150)->nullable();
            $table->text('observaciones')->nullable();
            $table->boolean('consentimiento_imagen')->default(false);
            $table->boolean('consentimiento_comunicaciones')->default(false);
            $table->string('ip', 45)->nullable();
            $table->string('estado', 15)->default('pendiente');
            $table->foreignId('hermano_id')->nullable()->constrained('hermanos')->nullOnDelete();
            $table->timestamps();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_alta');
        Schema::dropIfExists('noticia_imagenes');
    }
};
