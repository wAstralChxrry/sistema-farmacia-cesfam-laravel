<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventarios_fisicos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->string('ubicacion', 10);
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('estado', 15)->default('BORRADOR');
            $table->unsignedInteger('revision')->default(0);
            $table->timestamp('confirmado_at')->nullable();
            $table->timestamps();
        });
        Schema::create('inventario_fisico_detalles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventario_fisico_id')->constrained('inventarios_fisicos')->restrictOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->unsignedInteger('cantidad_sistema');
            $table->unsignedBigInteger('ultimo_movimiento_id')->nullable();
            $table->unsignedInteger('cantidad_contada')->nullable();
            $table->string('motivo', 255)->nullable();
            $table->string('resultado', 25)->nullable();
            $table->unique(['inventario_fisico_id', 'lote_id'], 'inv_fisico_lote_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_fisico_detalles');
        Schema::dropIfExists('inventarios_fisicos');
    }
};
