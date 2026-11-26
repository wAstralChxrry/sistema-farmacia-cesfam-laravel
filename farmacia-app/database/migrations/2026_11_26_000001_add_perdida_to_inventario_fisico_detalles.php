<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_fisico_detalles', function (Blueprint $table): void {
            $table->boolean('es_perdida')->default(false);
        });
    }

    public function down(): void
    {
        if (DB::table('inventario_fisico_detalles')->where('es_perdida', true)->exists()) {
            throw new RuntimeException('No se puede revertir la clasificación mientras existan pérdidas registradas en tomas físicas.');
        }
        Schema::table('inventario_fisico_detalles', function (Blueprint $table): void {
            $table->dropColumn('es_perdida');
        });
    }
};
