<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talonarios', function (Blueprint $table) {
            $table->index(['sorteo_loteria_id', 'numero']);
        });

        Schema::table('talonarios', function (Blueprint $table) {
            $table->dropUnique(['sorteo_loteria_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::table('talonarios', function (Blueprint $table) {
            $table->unique(['sorteo_loteria_id', 'numero']);
        });

        Schema::table('talonarios', function (Blueprint $table) {
            $table->dropIndex(['sorteo_loteria_id', 'numero']);
        });
    }
};
