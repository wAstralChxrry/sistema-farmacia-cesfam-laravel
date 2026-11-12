<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('establecimientos', function (Blueprint $table): void {
            $table->unsignedSmallInteger('dias_alerta_vencimiento')->default(30);
        });
        Schema::table('alertas', function (Blueprint $table): void {
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha_resolucion')->nullable();
        });
        Schema::create('alerta_condiciones', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 100)->unique();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('alerta_id')->nullable()->constrained('alertas')->restrictOnDelete();
            $table->boolean('vigente')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerta_condiciones');
        Schema::table('alertas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('resuelta_por');
            $table->dropColumn('fecha_resolucion');
        });
        Schema::table('establecimientos', fn (Blueprint $table) => $table->dropColumn('dias_alerta_vencimiento'));
    }
};
