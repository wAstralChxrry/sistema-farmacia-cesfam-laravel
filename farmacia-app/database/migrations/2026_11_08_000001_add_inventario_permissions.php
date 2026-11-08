<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['inventario.consultar', 'inventario.traspasar'] as $permission) {
            DB::table('permisos')->insertOrIgnore(['clave' => $permission]);
        }
        foreach (['administrador', 'tecnico_farmacia', 'quimico_farmaceutico'] as $role) {
            $roleId = DB::table('roles')->where('nombre', $role)->value('id');
            foreach ($role === 'quimico_farmaceutico' ? ['inventario.consultar'] : ['inventario.consultar', 'inventario.traspasar'] as $permission) {
                DB::table('rol_permiso')->insertOrIgnore(['rol_id' => $roleId, 'permiso_id' => DB::table('permisos')->where('clave', $permission)->value('id')]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permisos')->whereIn('clave', ['inventario.consultar', 'inventario.traspasar'])->pluck('id');
        DB::table('rol_permiso')->whereIn('permiso_id', $ids)->delete();
        DB::table('permisos')->whereIn('id', $ids)->delete();
    }
};
