<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programas_salud', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 80);
        });

        Schema::create('pacientes', function (Blueprint $table): void {
            $table->id();
            $table->string('rut', 12)->unique();
            $table->string('nombre', 100);
            $table->string('telefono', 20);
        });

        Schema::create('cuotas_paciente', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('programa_id')->constrained('programas_salud')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->integer('cantidad_mensual');
            $table->integer('cantidad_usada');
            $table->char('periodo', 7);
            $table->unique(['paciente_id', 'programa_id', 'producto_id', 'periodo'], 'cuotas_paciente_identidad_unique');
        });

        Schema::create('recetas', function (Blueprint $table): void {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->string('prescriptor', 100);
            $table->enum('tipo', ['ESTANDAR', 'RETENCION']);
            $table->date('fecha_emision');
            $table->date('vigente_hasta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recetas');
        Schema::dropIfExists('cuotas_paciente');
        Schema::dropIfExists('pacientes');
        Schema::dropIfExists('programas_salud');
    }
};
