<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_certificado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hermano_id')->constrained('hermanos')->cascadeOnDelete();
            $table->string('motivo', 255)->nullable();
            $table->string('estado', 15)->default('pendiente');
            $table->timestamp('atendida_en')->nullable();
            $table->timestamps();

            $table->index('estado');
        });

        Schema::create('arqueos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->cascadeOnDelete();
            $table->date('fecha');
            $table->decimal('contado', 10, 2);
            $table->decimal('saldo', 10, 2);
            $table->string('observaciones', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cuenta_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arqueos');
        Schema::dropIfExists('solicitudes_certificado');
    }
};
