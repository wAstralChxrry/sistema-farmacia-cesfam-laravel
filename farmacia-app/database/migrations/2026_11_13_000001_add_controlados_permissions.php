<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roleId = DB::table('roles')->where('nombre', 'quimico_farmaceutico')->value('id');
        foreach (['controlados.autorizar', 'controlados.corregir'] as $key) {
            DB::table('permisos')->insertOrIgnore(['clave' => $key]);
            $permissionId = DB::table('permisos')->where('clave', $key)->value('id');
            DB::table('rol_permiso')->insertOrIgnore(['rol_id' => $roleId, 'permiso_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('permisos')->whereIn('clave', ['controlados.autorizar', 'controlados.corregir'])->pluck('id');
        DB::table('rol_permiso')->whereIn('permiso_id', $ids)->delete();
        DB::table('permisos')->whereIn('id', $ids)->delete();
    }
};
