<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carro_grupos', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo_carro', 20);
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->unsignedInteger('cantidad_minima');
            $table->unique(['tipo_carro', 'producto_id', 'establecimiento_id'], 'carro_grupo_unico');
        });
        Schema::table('insumos_carro_paro', function (Blueprint $table): void {
            $table->foreignId('producto_id')->nullable()->constrained('productos')->restrictOnDelete();
            $table->foreignId('lote_id')->nullable()->constrained('lotes')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->nullable()->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('grupo_id')->nullable()->constrained('carro_grupos')->restrictOnDelete();
            $table->unique(['tipo_carro', 'producto_id', 'lote_id', 'establecimiento_id'], 'carro_lote_unico');
        });
        Schema::create('traspasos_carro', function (Blueprint $table): void {
            $table->id();
            $table->uuid('solicitud_id')->unique();
            $table->string('huella', 64);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        if (DB::table('traspasos_carro')->exists() || DB::table('insumos_carro_paro')->whereNotNull('lote_id')->exists()) {
            throw new RuntimeException('No se puede revertir la trazabilidad mientras existan traspasos a carros.');
        }
        Schema::dropIfExists('traspasos_carro');
        Schema::table('insumos_carro_paro', function (Blueprint $table): void {
            $table->dropUnique('carro_lote_unico');
            $table->dropConstrainedForeignId('producto_id');
            $table->dropConstrainedForeignId('lote_id');
            $table->dropConstrainedForeignId('establecimiento_id');
            $table->dropConstrainedForeignId('grupo_id');
        });
        Schema::dropIfExists('carro_grupos');
    }
};
