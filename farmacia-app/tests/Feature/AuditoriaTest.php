<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_auditoria_guarda_y_muestra_navegador_de_la_solicitud(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        request()->headers->set('User-Agent', 'Mozilla/5.0 Chrome/120.0 Safari/537.36 Edg/120.0');
        app(AuditLogger::class)->record('test.navegador');

        $this->assertSame('Microsoft Edge', AuditEvent::query()->where('event_key', 'test.navegador')->firstOrFail()->details['navegador']);
        $this->get('/auditoria?evento=test.navegador')->assertOk()->assertSee('Microsoft Edge');
    }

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

    public function test_filtro_de_fecha_incluye_el_dia_completo_y_excluye_los_dias_vecinos(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        foreach (['2024-02-28 23:59:59', '2024-02-29 00:00:00', '2024-02-29 23:59:59', '2024-03-01 00:00:00'] as $fecha) {
            DB::table('audit_events')->insert(['event_key' => 'filtro.prueba', 'path' => 'prueba', 'created_at' => $fecha]);
        }

        $this->actingAs($admin)->get('/auditoria?evento=filtro.prueba&desde=2024-02-29&hasta=2024-02-29')
            ->assertOk()->assertViewHas('eventos', fn ($eventos) => $eventos->pluck('created_at')->map->format('Y-m-d H:i:s')->all()
                === ['2024-02-29 23:59:59', '2024-02-29 00:00:00']);
    }

    public function test_filtro_acepta_ultimo_dia_admitido_sin_desbordar(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        DB::table('audit_events')->insert(['event_key' => 'filtro.maximo', 'path' => 'prueba', 'created_at' => '2024-02-29 23:59:59']);
        DB::table('audit_events')->insert(['event_key' => 'filtro.maximo', 'path' => 'sin-fecha', 'created_at' => null]);

        $this->actingAs($admin)->get('/auditoria?evento=filtro.maximo&hasta=9999-12-31')
            ->assertOk()->assertViewHas('eventos', fn ($eventos) => $eventos->count() === 1);
    }

    public function test_consulta_por_tipo_y_fecha_puede_usar_el_indice_en_sqlite(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('El formato de EXPLAIN depende del motor de base de datos.');
        }
        $plan = DB::select('EXPLAIN QUERY PLAN SELECT * FROM audit_events WHERE event_key = ? AND created_at >= ? AND created_at < ? ORDER BY created_at DESC, id DESC', [
            'authorization.denied', '2024-02-29 00:00:00', '2024-03-01 00:00:00',
        ]);

        $this->assertStringContainsString('audit_events_tipo_fecha_index', implode(' ', array_column($plan, 'detail')));
    }
}
