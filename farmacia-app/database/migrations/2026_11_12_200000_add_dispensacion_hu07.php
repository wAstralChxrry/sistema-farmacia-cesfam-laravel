<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispensaciones', function (Blueprint $table): void {
            $table->uuid('solicitud_id')->nullable()->unique();
            $table->string('solicitud_huella', 64)->nullable();
            $table->string('folio_simulado', 30)->nullable()->unique();
            $table->foreignId('establecimiento_id')->nullable()->constrained('establecimientos')->restrictOnDelete();
        });
        Schema::table('dispensacion_detalle', function (Blueprint $table): void {
            $table->foreignId('programa_id')->nullable()->constrained('programas_salud')->restrictOnDelete();
        });
        DB::table('permisos')->insertOrIgnore(['clave' => 'dispensacion.gestionar']);
        $permissionId = DB::table('permisos')->where('clave', 'dispensacion.gestionar')->value('id');
        foreach (['vendedor', 'tecnico_farmacia', 'quimico_farmaceutico'] as $role) {
            $roleId = DB::table('roles')->where('nombre', $role)->value('id');
            DB::table('rol_permiso')->insertOrIgnore(['rol_id' => $roleId, 'permiso_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        $id = DB::table('permisos')->where('clave', 'dispensacion.gestionar')->value('id');
        DB::table('rol_permiso')->where('permiso_id', $id)->delete();
        DB::table('permisos')->where('id', $id)->delete();
        Schema::table('dispensacion_detalle', fn (Blueprint $table) => $table->dropConstrainedForeignId('programa_id'));
        Schema::table('dispensaciones', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('establecimiento_id');
            $table->dropUnique(['solicitud_id']);
            $table->dropUnique(['folio_simulado']);
            $table->dropColumn(['solicitud_id', 'solicitud_huella', 'folio_simulado']);
        });
    }
};
