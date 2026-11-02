<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $roleNames = ['administrador', 'vendedor', 'tecnico_farmacia', 'quimico_farmaceutico'];
        $users = DB::table('users')->select('id', 'rut', 'role')->get();
        if ($users->contains(fn ($user) => ! in_array($user->role, $roleNames, true))) {
            throw new RuntimeException('Hay usuarios con roles desconocidos; no se modificó el esquema.');
        }

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 40)->unique();
        });
        Schema::create('permisos', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 60)->unique();
        });
        Schema::create('rol_permiso', function (Blueprint $table): void {
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->primary(['rol_id', 'permiso_id']);
        });

        $roles = [];
        foreach ($roleNames as $name) {
            $roles[$name] = DB::table('roles')->insertGetId(['nombre' => $name]);
        }
        $permissions = [];
        foreach (['dashboard.acceder', 'usuarios.gestionar', 'controlados.consultar'] as $key) {
            $permissions[$key] = DB::table('permisos')->insertGetId(['clave' => $key]);
        }
        foreach ($roles as $name => $id) {
            $keys = ['dashboard.acceder'];
            if ($name === 'administrador') {
                $keys[] = 'usuarios.gestionar';
            }
            if (in_array($name, ['administrador', 'quimico_farmaceutico'], true)) {
                $keys[] = 'controlados.consultar';
            }
            foreach ($keys as $key) {
                DB::table('rol_permiso')->insert(['rol_id' => $id, 'permiso_id' => $permissions[$key]]);
            }
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
        });
        foreach ($users as $user) {
            $key = 'login:'.Str::transliterate(Str::lower($user->rut));
            $attempts = min(RateLimiter::attempts($key), 5);
            $remaining = RateLimiter::availableIn($key);
            DB::table('users')->where('id', $user->id)->update([
                'role_id' => $roles[$user->role],
                'failed_attempts' => $attempts,
                'locked_until' => $attempts >= 5 && $remaining > 0 ? now()->addSeconds($remaining) : null,
            ]);
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
            $table->dropColumn(['role_id', 'failed_attempts', 'locked_until']);
        });
        Schema::dropIfExists('rol_permiso');
        Schema::dropIfExists('permisos');
        Schema::dropIfExists('roles');
    }
};
