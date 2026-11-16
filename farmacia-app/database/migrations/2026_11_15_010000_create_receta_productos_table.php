<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receta_productos', function (Blueprint $table): void {
            $table->foreignId('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->primary(['receta_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('receta_productos')->exists()) {
            throw new RuntimeException('No se puede eliminar el detalle de recetas sin un procedimiento de respaldo.');
        }
        Schema::dropIfExists('receta_productos');
    }
};
