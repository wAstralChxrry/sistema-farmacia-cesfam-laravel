<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establecimientos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 50)->unique();
            $table->string('nombre', 150);
            $table->timestamps();
        });
        Schema::create('lotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->string('numero_lote', 100);
            $table->date('fecha_vencimiento');
            $table->timestamps();
            $table->unique(['producto_id', 'numero_lote']);
        });
        Schema::create('existencias', function (Blueprint $table): void {
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->enum('ubicacion', ['BODEGA', 'VITRINA']);
            $table->unsignedInteger('cantidad');
            $table->timestamps();
            $table->primary(['lote_id', 'establecimiento_id', 'ubicacion']);
        });
        Schema::create('movimientos_stock', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('ubicacion', ['BODEGA', 'VITRINA']);
            $table->string('tipo', 40);
            $table->unsignedInteger('cantidad');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
        Schema::dropIfExists('existencias');
        Schema::dropIfExists('lotes');
        Schema::dropIfExists('establecimientos');
    }
};
