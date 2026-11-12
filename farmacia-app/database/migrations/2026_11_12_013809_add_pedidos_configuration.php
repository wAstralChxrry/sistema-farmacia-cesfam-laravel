<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('configuracion_pedidos', function (Blueprint $table): void {
            $table->foreignId('establecimiento_id')->primary()->constrained('establecimientos')->restrictOnDelete();
            $table->unsignedTinyInteger('porcentaje_critico');
            $table->timestamps();
        });
        Schema::create('stock_objetivos', function (Blueprint $table): void {
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->unsignedInteger('stock_maximo');
            $table->timestamps();
            $table->primary(['establecimiento_id', 'producto_id']);
        });
        Schema::table('productos', function (Blueprint $table): void {
            $table->unsignedInteger('unidades_por_lote')->nullable();
        });
        DB::table('permisos')->insertOrIgnore(['clave' => 'pedidos.gestionar']);
        $roleId = DB::table('roles')->where('nombre', 'administrador')->value('id');
        $permissionId = DB::table('permisos')->where('clave', 'pedidos.gestionar')->value('id');
        DB::table('rol_permiso')->insertOrIgnore(['rol_id' => $roleId, 'permiso_id' => $permissionId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permisos')->where('clave', 'pedidos.gestionar')->value('id');
        DB::table('rol_permiso')->where('permiso_id', $permissionId)->delete();
        DB::table('permisos')->where('id', $permissionId)->delete();
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn('unidades_por_lote');
        });
        Schema::dropIfExists('stock_objetivos');
        Schema::dropIfExists('configuracion_pedidos');
    }
};
