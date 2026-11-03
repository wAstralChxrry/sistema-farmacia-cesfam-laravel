<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Hu01MigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_migration_preserves_existing_user_audit_and_temporary_lock(): void
    {
        $steps = DB::table('migrations')->where('migration', '>=', '2026_11_02_011823_align_hu01_roles_permissions_and_lockout')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps, '--force' => true])->assertExitCode(0);
        $id = DB::table('users')->insertGetId([
            'rut' => '11111111-1', 'name' => 'Usuario ficticio', 'phone' => '900000000',
            'role' => 'administrador', 'is_active' => true, 'email' => 'temporal@example.test', 'password' => bcrypt('ClaveFicticia123'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('audit_events')->insert([
            'actor_user_id' => $id, 'event_key' => 'test.legacy', 'path' => 'prueba',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            RateLimiter::hit('login:11111111-1', 900);
        }

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $user = DB::table('users')->where('id', $id)->first();
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertSame('administrador', DB::table('roles')->where('id', $user->role_id)->value('nombre'));
        $this->assertSame(5, $user->failed_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $id, 'event_key' => 'test.legacy']);

        $this->artisan('migrate:rollback', ['--step' => $steps, '--force' => true])->assertExitCode(0);
        $this->assertDatabaseHas('users', ['id' => $id, 'role' => 'administrador']);
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $id, 'event_key' => 'test.legacy']);
    }
}
