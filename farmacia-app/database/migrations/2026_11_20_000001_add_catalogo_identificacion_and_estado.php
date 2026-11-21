<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->string('sku', 100)->nullable()->unique();
            $table->decimal('precio_inicial', 12, 2)->nullable();
            $table->boolean('activo')->default(true);
        });

        DB::table('productos')->orderBy('id')->chunkById(500, function ($productos): void {
            foreach ($productos as $producto) {
                DB::table('productos')->where('id', $producto->id)->update(['sku' => 'SKU-LEGADO-'.$producto->id]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'precio_inicial', 'activo']);
        });
    }
};
