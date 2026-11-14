<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['carro.consultar', 'carro.gestionar'] as $key) {
            DB::table('permisos')->insertOrIgnore(['clave' => $key]);
            $permissionId = DB::table('permisos')->where('clave', $key)->value('id');
            $roles = $key === 'carro.consultar' ? ['tecnico_farmacia', 'quimico_farmaceutico'] : ['tecnico_farmacia'];
            foreach ($roles as $role) {
                $roleId = DB::table('roles')->where('nombre', $role)->value('id');
                DB::table('rol_permiso')->insertOrIgnore(['rol_id' => $roleId, 'permiso_id' => $permissionId]);
            }
        }
        Schema::create('carro_alerta_condiciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('insumo_id')->constrained('insumos_carro_paro')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->foreignId('alerta_id')->constrained('alertas')->restrictOnDelete();
            $table->boolean('vigente');
            $table->unique(['insumo_id', 'tipo']);
        });
        Schema::create('unidosis_preparaciones', function (Blueprint $table): void {
            $table->id();
            $table->uuid('solicitud_id')->unique();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('huella', 64);
            $table->timestamp('created_at');
        });
        Schema::table('unidosis', function (Blueprint $table): void {
            $table->foreignId('preparacion_id')->nullable()->constrained('unidosis_preparaciones')->restrictOnDelete();
            $table->string('producto_nombre', 120)->nullable();
            $table->string('producto_concentracion', 100)->nullable();
            $table->string('lote_numero', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('unidosis', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('preparacion_id');
            $table->dropColumn(['producto_nombre', 'producto_concentracion', 'lote_numero']);
        });
        Schema::dropIfExists('unidosis_preparaciones');
        Schema::dropIfExists('carro_alerta_condiciones');
        $ids = DB::table('permisos')->whereIn('clave', ['carro.consultar', 'carro.gestionar'])->pluck('id');
        DB::table('rol_permiso')->whereIn('permiso_id', $ids)->delete();
        DB::table('permisos')->whereIn('id', $ids)->delete();
    }
};
