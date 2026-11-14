<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_ve_y_filtra_eventos_incluyendo_accesos_denegados(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        AuditEvent::query()->create(['event_key' => 'authorization.denied', 'actor_user_id' => $admin->id, 'path' => 'controlados']);
        AuditEvent::query()->create(['event_key' => 'login.failed', 'path' => 'login']);

        $this->actingAs($admin)->get('/auditoria')->assertOk()->assertSee('Acceso denegado')->assertSee('Intento de inicio fallido')->assertSee($admin->name);
        $this->get('/auditoria?evento=authorization.denied')->assertOk()
            ->assertViewHas('eventos', fn ($eventos) => $eventos->count() === 1 && $eventos->first()->event_key === 'authorization.denied');
        $this->get('/auditoria?hasta=2020-01-01')->assertOk()->assertSee('No hay eventos para los filtros seleccionados.');
        $this->get('/dashboard')->assertSee('href="'.route('auditoria.index').'"', false);
    }

    public function test_otros_roles_no_pueden_consultar_auditoria(): void
    {
        foreach ([UserRole::TecnicoFarmacia, UserRole::Vendedor, UserRole::QuimicoFarmaceutico] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/auditoria')->assertForbidden();
        }
        $this->assertDatabaseHas('audit_events', ['event_key' => 'authorization.denied', 'path' => 'auditoria']);
    }
}
