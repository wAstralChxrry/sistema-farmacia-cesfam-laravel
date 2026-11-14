<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidosis_controladas_solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('solicitud_id')->unique();
            $table->string('huella', 64);
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->string('ubicacion', 20);
            $table->integer('cantidad');
            $table->date('fecha_vencimiento');
            $table->string('estado', 20)->default('PENDIENTE');
            $table->foreignId('qf_usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('fecha_autorizacion')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('unidosis_libro_controlados', function (Blueprint $table): void {
            $table->foreignId('unidosis_id')->unique()->constrained('unidosis')->restrictOnDelete();
            $table->foreignId('libro_id')->unique()->constrained('libro_controlados')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidosis_libro_controlados');
        Schema::dropIfExists('unidosis_controladas_solicitudes');
    }
};
