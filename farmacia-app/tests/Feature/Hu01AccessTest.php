<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Hu01AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendedor_is_denied_controlados_and_attempt_is_audited(): void
    {
        $user = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($user)->get('/controlados')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $user->id, 'event_key' => 'authorization.denied', 'path' => 'controlados']);
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get("/users/{$user->id}")
            ->assertOk()->assertSee('Acceso denegado')->assertSee('controlados');
    }

    public function test_not_found_page_is_branded_for_guests_and_authenticated_users(): void
    {
        $this->get('/direccion-inexistente')->assertNotFound()->assertSee('Página no encontrada')->assertSee('Ir a iniciar sesión');
        $this->actingAs(User::factory()->create())->get('/direccion-inexistente')
            ->assertNotFound()->assertSee('Farmacia CESFAM')->assertSee('Volver al inicio');
    }

    public function test_five_failed_logins_block_even_correct_credentials(): void
    {
        $user = User::factory()->create();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['rut' => $user->rut, 'password' => 'incorrecta'])->assertSessionHasErrors('rut');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.12'])
            ->post('/login', ['rut' => $user->rut, 'password' => 'password'])->assertSessionHasErrors('rut');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'login.blocked']);

        $this->travel(15)->minutes();
        $this->post('/login', ['rut' => $user->rut, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_each_role_sees_its_own_menu(): void
    {
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($seller)->get('/dashboard')->assertOk()->assertSee('Mostrador')->assertDontSee('Libro de controlados')->assertDontSee('Usuarios');
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Usuarios')->assertSee('Libro de controlados');
        $technician = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->actingAs($technician)->get('/dashboard')->assertOk()->assertSee('Recepción de remesas')->assertDontSee('Usuarios');
        $pharmacist = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $this->actingAs($pharmacist)->get('/dashboard')->assertOk()->assertSee('Libro de controlados')->assertDontSee('Usuarios');
    }

    public function test_session_keep_alive_requires_authentication(): void
    {
        $this->postJson('/session/keep-alive')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->post('/session/keep-alive')->assertNoContent();
    }

    public function test_authenticated_page_contains_session_warning(): void
    {
        config(['session.lifetime' => 15]);

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('data-lifetime="15"', false)
            ->assertSee('Tu sesión está por vencer')
            ->assertSee('Continuar sesión');
    }

    public function test_user_list_has_vector_back_navigation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);

        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertSee('Volver al Dashboard')
            ->assertSee('<svg', false);
    }

    public function test_user_list_filters_by_name_role_and_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        User::factory()->create(['name' => 'Prueba Encontrada', 'role' => UserRole::Vendedor, 'is_active' => true]);
        User::factory()->create(['name' => 'Prueba Inactiva', 'role' => UserRole::Vendedor, 'is_active' => false]);
        User::factory()->create(['name' => 'Prueba Técnico', 'role' => UserRole::TecnicoFarmacia, 'is_active' => true]);

        $this->actingAs($admin)->get('/users?q=Prueba&role=vendedor&status=active')
            ->assertOk()->assertSee('Prueba Encontrada')->assertDontSee('Prueba Inactiva')->assertDontSee('Prueba Técnico');
    }

    public function test_administrator_can_create_edit_and_deactivate_a_user(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $data = [
            'rut' => '11111111-1',
            'name' => 'Usuario de prueba',
            'phone' => '9 0000 0000',
            'role' => UserRole::Vendedor->value,
            'password' => 'ClaveDePrueba123',
            'password_confirmation' => 'ClaveDePrueba123',
        ];

        $this->actingAs($admin)->get('/users/create')->assertOk();
        $this->post('/users', $data)->assertRedirect('/users');
        $user = User::query()->where('rut', $data['rut'])->firstOrFail();
        $this->get("/users/{$user->id}/edit")->assertOk();
        $this->put("/users/{$user->id}", [...$data, 'name' => 'Nombre actualizado', 'role' => UserRole::TecnicoFarmacia->value, 'password' => '', 'password_confirmation' => ''])->assertRedirect('/users');
        $this->assertSame(UserRole::TecnicoFarmacia, $user->fresh()->role);
        $this->assertDatabaseHas('roles', ['id' => $user->fresh()->role_id, 'nombre' => UserRole::TecnicoFarmacia->value]);
        $this->patch("/users/{$user->id}/status")->assertRedirect('/users')->assertSessionHas('status', 'Usuario desactivado.');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nombre actualizado', 'is_active' => false]);
        $this->assertDatabaseHas('audit_events', ['subject_user_id' => $user->id, 'event_key' => 'user.deactivated']);
        $this->get("/users/{$user->id}")->assertOk();
        $this->patch("/users/{$user->id}/status")->assertRedirect('/users')->assertSessionHas('status', 'Usuario reactivado.');
    }

    public function test_user_creation_rejects_short_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);

        $this->actingAs($admin)->post('/users', [
            'rut' => '11111111-1', 'name' => 'Usuario de prueba', 'phone' => '9 0000 0000',
            'role' => UserRole::Vendedor->value, 'password' => 'corta123', 'password_confirmation' => 'corta123',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['rut' => '11111111-1']);
    }

    public function test_user_creation_rejects_invalid_and_duplicate_rut(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        User::factory()->create(['rut' => '11111111-1']);
        $data = [
            'name' => 'Usuario de prueba', 'phone' => '9 0000 0000',
            'role' => UserRole::Vendedor->value, 'password' => 'ClaveDePrueba123',
            'password_confirmation' => 'ClaveDePrueba123',
        ];

        $this->actingAs($admin)->post('/users', [...$data, 'rut' => '11111111-2'])->assertSessionHasErrors('rut');
        $this->post('/users', [...$data, 'rut' => '11x111111-1'])->assertSessionHasErrors('rut');
        $this->post('/users', [...$data, 'rut' => '11.111.111-1'])->assertSessionHasErrors('rut');
        $this->assertDatabaseCount('users', 2);
    }

    public function test_inactive_user_cannot_login_and_history_is_preserved(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $user = User::factory()->create(['role' => UserRole::Vendedor]);

        $this->actingAs($admin)->patch("/users/{$user->id}/status")->assertRedirect('/users');
        $this->post('/logout');
        $this->post('/login', ['rut' => $user->rut, 'password' => 'password'])->assertSessionHasErrors('rut');
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
        $this->assertDatabaseHas('audit_events', ['subject_user_id' => $user->id, 'event_key' => 'user.deactivated']);
        $this->actingAs($admin)->get("/users/{$user->id}")->assertOk();
    }

    public function test_phone_rejects_letters_even_without_browser_validation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/users', [
            'rut' => '11111111-1', 'name' => 'Usuario de prueba', 'phone' => 'sin teléfono',
            'role' => UserRole::Vendedor->value, 'password' => 'ClaveDePrueba123', 'password_confirmation' => 'ClaveDePrueba123',
        ])->assertSessionHasErrors('phone');
        $this->assertDatabaseMissing('users', ['rut' => '11111111-1']);
    }

    public function test_role_and_permission_are_stored_and_denials_are_audited(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->assertDatabaseHas('roles', ['id' => $admin->role_id, 'nombre' => 'administrador']);
        $this->assertTrue($admin->hasPermission('usuarios.gestionar'));
        $admin->roleRecord->permissions()->detach();

        $this->actingAs($admin)->get('/users')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $admin->id, 'event_key' => 'authorization.denied']);
    }

    public function test_dashboard_requires_its_database_permission(): void
    {
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $seller->roleRecord->permissions()->detach();

        $this->actingAs($seller)->get('/dashboard')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $seller->id, 'event_key' => 'authorization.denied']);
    }

    public function test_controlled_ledger_placeholder_follows_role_matrix(): void
    {
        foreach ([
            [UserRole::Administrador, 200],
            [UserRole::QuimicoFarmaceutico, 200],
            [UserRole::TecnicoFarmacia, 403],
            [UserRole::Vendedor, 403],
        ] as [$role, $status]) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/controlados')->assertStatus($status);
        }
    }

    public function test_account_lock_lasts_fifteen_minutes_from_the_fifth_failure(): void
    {
        $user = User::factory()->create();
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/login', ['rut' => $user->rut, 'password' => 'incorrecta']);
        }
        $this->assertSame(4, $user->fresh()->failed_attempts);
        $this->travel(5)->minutes();
        $this->post('/login', ['rut' => $user->rut, 'password' => 'incorrecta']);
        $locked = $user->fresh();
        $this->assertSame(5, $locked->failed_attempts);
        $this->assertSame(now()->addMinutes(15)->timestamp, $locked->locked_until->timestamp);

        $this->travel(11)->minutes();
        $this->post('/login', ['rut' => $user->rut, 'password' => 'password'])->assertSessionHasErrors('rut');
        $this->assertGuest();
        $this->travel(4)->minutes();
        $this->post('/login', ['rut' => $user->rut, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, $user->fresh()->failed_attempts);
        $this->assertNull($user->fresh()->locked_until);
    }
}
