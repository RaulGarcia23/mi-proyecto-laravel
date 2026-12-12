<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('tipo', 10)->default('banco');
            $table->string('iban', 34)->nullable();
            $table->decimal('saldo_inicial', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('categorias_movimiento', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('tipo', 10);
            $table->timestamps();
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150)->unique();
            $table->string('nif', 15)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10)->index();
            $table->date('fecha')->index();
            $table->string('concepto');
            $table->foreignId('categoria_id')->constrained('categorias_movimiento')->restrictOnDelete();
            $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
            $table->foreignId('anio_cofrade_id')->constrained('anios_cofrades')->restrictOnDelete();
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->restrictOnDelete();
            $table->boolean('con_iva')->default(false);
            $table->decimal('base_imponible', 12, 2)->nullable();
            $table->decimal('iva_porcentaje', 5, 2)->nullable();
            $table->decimal('iva_importe', 12, 2)->nullable();
            $table->decimal('importe', 12, 2);
            $table->string('estado', 10)->default('pagado');
            $table->string('numero_factura', 50)->nullable();
            $table->string('factura_ruta')->nullable();
            $table->string('factura_nombre')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('categorias_movimiento');
        Schema::dropIfExists('cuentas');
    }
};
