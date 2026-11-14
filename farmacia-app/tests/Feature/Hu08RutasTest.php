<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Hu08RutasTest extends TestCase
{
    use RefreshDatabase;

    public function test_permisos_del_libro_y_autorizaciones_por_rol(): void
    {
        foreach ([UserRole::Administrador, UserRole::QuimicoFarmaceutico] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/controlados')->assertOk()->assertSee('Libro de controlados');
        }
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $this->actingAs($qf)->get('/autorizaciones')->assertOk()->assertSee('Pendientes de autorización');
        foreach ([UserRole::Administrador, UserRole::TecnicoFarmacia, UserRole::Vendedor] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/autorizaciones')->assertForbidden();
            $this->post('/autorizaciones/1', [])->assertForbidden();
            $this->get('/controlados/1/corregir')->assertForbidden();
            $this->assertDatabaseHas('audit_events', ['actor_user_id' => $user->id, 'event_key' => 'authorization.denied']);
        }
    }
}
