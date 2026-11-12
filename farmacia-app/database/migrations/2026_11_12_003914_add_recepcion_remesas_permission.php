<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('permisos')->insertOrIgnore(['clave' => 'remesas.recibir']);
        $roleId = DB::table('roles')->where('nombre', 'tecnico_farmacia')->value('id');
        $permissionId = DB::table('permisos')->where('clave', 'remesas.recibir')->value('id');
        DB::table('rol_permiso')->insertOrIgnore(['rol_id' => $roleId, 'permiso_id' => $permissionId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $id = DB::table('permisos')->where('clave', 'remesas.recibir')->value('id');
        DB::table('rol_permiso')->where('permiso_id', $id)->delete();
        DB::table('permisos')->where('id', $id)->delete();
    }
};
