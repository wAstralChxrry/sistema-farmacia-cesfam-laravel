<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->timestamps();
        });
        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->string('codigo_barras', 100)->unique();
            $table->string('concentracion', 100)->nullable();
            $table->boolean('controlado')->default(false);
            $table->unsignedInteger('stock_minimo')->default(0);
            $table->timestamps();
        });
        DB::table('permisos')->insert(['clave' => 'productos.gestionar']);
        DB::table('rol_permiso')->insert([
            'rol_id' => DB::table('roles')->where('nombre', 'administrador')->value('id'),
            'permiso_id' => DB::table('permisos')->where('clave', 'productos.gestionar')->value('id'),
        ]);
    }

    public function down(): void
    {
        $id = DB::table('permisos')->where('clave', 'productos.gestionar')->value('id');
        DB::table('rol_permiso')->where('permiso_id', $id)->delete();
        DB::table('permisos')->where('id', $id)->delete();
        Schema::dropIfExists('productos');
        Schema::dropIfExists('categorias');
    }
};
