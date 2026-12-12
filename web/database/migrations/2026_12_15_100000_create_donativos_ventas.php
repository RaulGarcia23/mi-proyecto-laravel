<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donativos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->foreignId('hermano_id')->nullable()->constrained('hermanos')->nullOnDelete();
            $table->string('donante', 150)->nullable();
            $table->string('tipo', 15);
            $table->string('concepto', 200);
            $table->string('destino', 150)->nullable();
            $table->decimal('importe', 10, 2)->nullable();
            $table->boolean('anonimo')->default(false);
            $table->date('agradecido_en')->nullable();
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['anio_cofrade_id', 'fecha']);
            $table->index('hermano_id');
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150)->unique();
            $table->decimal('precio', 8, 2);
            $table->integer('stock')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades');
            $table->foreignId('producto_id')->constrained('productos');
            $table->unsignedInteger('cantidad');
            $table->decimal('precio', 8, 2);
            $table->decimal('importe', 10, 2);
            $table->string('comprador', 150)->nullable();
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->timestamps();

            $table->index(['anio_cofrade_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('donativos');
    }
};
