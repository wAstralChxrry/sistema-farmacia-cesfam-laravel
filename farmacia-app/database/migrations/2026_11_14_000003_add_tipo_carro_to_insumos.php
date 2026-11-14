<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insumos_carro_paro', function (Blueprint $table): void {
            $table->string('tipo_carro', 20)->default('PARO');
        });
    }

    public function down(): void
    {
        if (DB::table('insumos_carro_paro')->where('tipo_carro', 'TRATAMIENTO')->exists()) {
            throw new RuntimeException('No se puede eliminar la clasificación mientras existan insumos del carro de tratamiento.');
        }
        Schema::table('insumos_carro_paro', function (Blueprint $table): void {
            $table->dropColumn('tipo_carro');
        });
    }
};
