<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_carro_paro', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->integer('cantidad_actual');
            $table->integer('cantidad_minima');
            $table->date('fecha_vencimiento');
        });

        Schema::create('pedidos', function (Blueprint $table): void {
            $table->id();
            $table->string('numero_orden', 30)->unique();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->date('fecha_emision');
            $table->string('estado', 20);
        });

        Schema::create('pedido_detalle', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->integer('cantidad_sugerida');
            $table->integer('cantidad_pedida');
            $table->unique(['pedido_id', 'producto_id']);
        });

        Schema::create('remesas', function (Blueprint $table): void {
            $table->id();
            $table->string('guia_despacho', 30)->unique();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->date('fecha_recepcion');
            $table->string('estado', 20);
        });

        Schema::create('remesa_detalle', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('remesa_id')->constrained('remesas')->restrictOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->integer('cantidad_despachada');
            $table->integer('cantidad_recibida');
            $table->string('observacion', 255)->nullable();
            $table->unique(['remesa_id', 'lote_id']);
        });

        Schema::create('unidosis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->integer('cantidad');
            $table->date('fecha_preparacion');
            $table->date('fecha_vencimiento');
            $table->string('rotulo_codigo', 40)->unique();
        });

        Schema::create('alertas', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo', 30);
            $table->foreignId('establecimiento_id')->nullable()->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->restrictOnDelete();
            $table->foreignId('lote_id')->nullable()->constrained('lotes')->restrictOnDelete();
            $table->foreignId('insumo_id')->nullable()->constrained('insumos_carro_paro')->restrictOnDelete();
            $table->string('mensaje', 255);
            $table->string('estado', 20);
            $table->dateTime('fecha_generacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
        Schema::dropIfExists('unidosis');
        Schema::dropIfExists('remesa_detalle');
        Schema::dropIfExists('remesas');
        Schema::dropIfExists('pedido_detalle');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('insumos_carro_paro');
    }
};
