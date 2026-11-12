<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoMostradorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Hu07MostradorTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_permitidos_consultan_el_mostrador_y_administrador_no(): void
    {
        foreach ([UserRole::Vendedor, UserRole::TecnicoFarmacia, UserRole::QuimicoFarmaceutico] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/mostrador')->assertOk()->assertSee('Dispensación en mostrador');
        }
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get('/mostrador')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $admin->id, 'event_key' => 'authorization.denied']);
    }

    public function test_vendedor_no_puede_acceder_a_dispensacion_de_retencion(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $patient = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente ficticio', 'telefono' => '12345678']);
        $recipe = DB::table('recetas')->insertGetId(['paciente_id' => $patient, 'numero' => 'R-1', 'prescriptor' => 'Prueba', 'tipo' => 'RETENCION', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->toDateString()]);
        $dispensation = DB::table('dispensaciones')->insertGetId(['paciente_id' => $patient, 'receta_id' => $recipe, 'usuario_id' => $tecnico->id, 'estado' => 'PENDIENTE_AUTORIZACION', 'total' => 0, 'fecha_hora' => now()]);
        $this->actingAs($seller)->get('/mostrador/'.$dispensation)->assertForbidden();
        $this->post('/mostrador/'.$dispensation.'/comprobante')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $seller->id, 'event_key' => 'authorization.denied', 'entidad' => 'dispensaciones', 'entidad_id' => $dispensation]);
    }

    public function test_busca_paciente_sin_publicar_el_rut_en_la_url(): void
    {
        $user = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $patient = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente ficticio', 'telefono' => '12345678']);
        $this->actingAs($user)->post('/mostrador/buscar', ['rut' => '12.345.678-5'])->assertRedirect('/mostrador')->assertSessionHas('mostrador.paciente_id', $patient);
        $this->get('/mostrador')->assertOk()->assertSee('Paciente ficticio');
        $this->from('/mostrador')->post('/mostrador/buscar', ['rut' => 'incorrecto'])->assertSessionHasErrors('rut')->assertSessionMissing('mostrador.paciente_id');
        $this->post('/mostrador/buscar', ['rut' => '12.345.678-5'])->assertSessionHas('mostrador.paciente_id', $patient);
        $this->post('/mostrador/buscar', ['rut' => '11.111.111-1'])->assertRedirect('/mostrador')->assertSessionMissing('mostrador.paciente_id');
    }

    public function test_muestra_optativa_crea_datos_trazables_una_sola_vez(): void
    {
        User::factory()->create(['role' => UserRole::Administrador]);
        $this->seed(DemoMostradorSeeder::class);
        $this->seed(DemoMostradorSeeder::class);
        $this->assertSame(1, DB::table('pacientes')->where('rut', '12345678-5')->count());
        $this->assertSame(1, DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->count());
        $this->assertSame(1, DB::table('movimientos_stock')->where('tipo', 'registro_inicial')->count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'stock.initial_registered']);
    }

    public function test_registra_entrega_y_muestra_comprobante_simulado(): void
    {
        $user = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->seed(DemoMostradorSeeder::class);
        $product = DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->value('id');
        $patient = DB::table('pacientes')->where('rut', '12345678-5')->value('id');
        $data = [
            'solicitud_id' => (string) Str::uuid(),
            'paciente_id' => $patient,
            'receta_id' => DB::table('recetas')->where('paciente_id', $patient)->value('id'),
            'establecimiento_id' => DB::table('establecimientos')->where('codigo', 'DEMO-HU07')->value('id'),
            'lineas' => [['producto_id' => $product, 'programa_id' => DB::table('programas_salud')->where('codigo', 'GES')->value('id'), 'cantidad' => 2]],
        ];
        $this->actingAs($user)->post('/mostrador', $data)->assertSessionHasNoErrors()->assertRedirect();
        $delivery = DB::table('dispensaciones')->first();
        $this->assertNotNull($delivery);
        $this->assertStringStartsWith('SIM-', $delivery->folio_simulado);
        $this->assertNull($delivery->numero_comprobante);
        $this->get('/mostrador/'.$delivery->id)->assertOk()->assertSee('Comprobante simulado')->assertSee('no es una boleta electrónica tributaria');
        $this->post('/mostrador', $data)->assertRedirect();
        $this->assertSame(1, DB::table('dispensaciones')->count());
        $this->assertSame(8, DB::table('existencias')->where('lote_id', DB::table('lotes')->where('producto_id', $product)->value('id'))->value('cantidad'));
    }

    public function test_vendedor_no_ve_productos_controlados_en_el_mostrador(): void
    {
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Muestra']);
        DB::table('productos')->insert(['nombre' => 'Controlado ficticio', 'codigo_barras' => 'CONTROLADO', 'categoria_id' => $category, 'controlado' => true, 'stock_minimo' => 0]);
        $this->actingAs($seller)->get('/mostrador')->assertOk()->assertDontSee('Controlado ficticio')->assertDontSee('CONTROLADO');
    }
}
