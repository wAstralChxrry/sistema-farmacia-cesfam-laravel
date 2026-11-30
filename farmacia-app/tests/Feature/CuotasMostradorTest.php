<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoEscenariosSeeder;
use Database\Seeders\DemoMostradorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CuotasMostradorTest extends TestCase
{
    use RefreshDatabase;

    public function test_tecnico_registra_cuota_explicita_sin_sobrescribir_existentes(): void
    {
        $user = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->seed(DemoMostradorSeeder::class);
        $patient = DB::table('pacientes')->where('rut', '12345678-5')->value('id');
        $product = DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->value('id');
        $program = DB::table('programas_salud')->insertGetId(['codigo' => 'AUGE', 'nombre' => 'AUGE']);
        DB::table('cuotas_paciente')->where('paciente_id', $patient)->update(['cantidad_usada' => 4]);
        $data = ['paciente_id' => $patient, 'producto_id' => $product, 'programa_id' => $program, 'periodo' => now()->format('Y-m'), 'cantidad_mensual' => 12];

        $this->actingAs($user)->withSession(['mostrador.paciente_id' => $patient])->get('/mostrador')->assertOk()->assertSee('Registrar cuota mensual ficticia')->assertSee('no verifica afiliación ni cuotas con una fuente externa');
        $this->post('/mostrador/cuotas', $data)->assertRedirect('/mostrador')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cuotas_paciente', [...$data, 'cantidad_usada' => 0]);
        $quota = DB::table('cuotas_paciente')->where('programa_id', $program)->first();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'cuota.created', 'entidad' => 'cuotas_paciente', 'entidad_id' => $quota->id]);
        $this->post('/mostrador/cuotas', [...$data, 'cantidad_mensual' => 50])->assertSessionHasErrors('cuota');
        $this->assertDatabaseHas('cuotas_paciente', [...$data, 'cantidad_usada' => 0]);
        $this->assertDatabaseHas('cuotas_paciente', ['paciente_id' => $patient, 'cantidad_mensual' => 10, 'cantidad_usada' => 4]);
    }

    public function test_solo_roles_permitidos_con_paciente_vigente_y_datos_validos(): void
    {
        $user = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $this->seed(DemoMostradorSeeder::class);
        $patient = DB::table('pacientes')->where('rut', '12345678-5')->value('id');
        $product = DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->value('id');
        $program = DB::table('programas_salud')->where('codigo', 'GES')->value('id');
        $data = ['paciente_id' => $patient, 'producto_id' => $product, 'programa_id' => $program, 'periodo' => now()->format('Y-m'), 'cantidad_mensual' => 5];

        $this->actingAs($user)->withSession(['mostrador.paciente_id' => $patient])->post('/mostrador/cuotas', [...$data, 'paciente_id' => $patient + 1])->assertSessionHasErrors('paciente_id');
        $this->post('/mostrador/cuotas', [...$data, 'periodo' => '2026-99'])->assertSessionHasErrors('periodo');
        $this->post('/mostrador/cuotas', [...$data, 'periodo' => now()->addMonth()->format('Y-m')])->assertSessionHasErrors('periodo');
        $this->post('/mostrador/cuotas', [...$data, 'cantidad_mensual' => -1])->assertSessionHasErrors('cantidad_mensual');
        DB::table('productos')->where('id', $product)->update(['activo' => false]);
        $this->post('/mostrador/cuotas', $data)->assertSessionHasErrors('cuota');
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($seller)->post('/mostrador/cuotas', $data)->assertForbidden();
        $this->assertDatabaseHas('cuotas_paciente', ['paciente_id' => $patient, 'periodo' => $data['periodo'], 'cantidad_mensual' => 10, 'cantidad_usada' => 0]);
        $this->assertSame(1, DB::table('cuotas_paciente')->where('paciente_id', $patient)->count());
    }

    public function test_paciente_nuevo_receta_cuota_y_dispensacion_forman_flujo_completo(): void
    {
        $user = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->seed(DemoEscenariosSeeder::class);
        $product = DB::table('productos')->where('codigo_barras', 'DEMO-ESC-A')->value('id');
        $program = DB::table('programas_salud')->where('codigo', 'GES')->value('id');
        $site = DB::table('establecimientos')->where('codigo', 'DEMO-ESCENARIOS')->value('id');
        $this->actingAs($user)->post('/mostrador/pacientes', ['rut' => '90000105-3', 'nombre' => 'Paciente ficticio nuevo', 'telefono' => '9 1234 5678'])->assertSessionHasNoErrors();
        $patient = DB::table('pacientes')->where('rut', '90000105-3')->value('id');
        $this->post('/mostrador/recetas', ['paciente_id' => $patient, 'numero' => 'R-NUEVA-CUOTA', 'prescriptor' => 'Prescriptor ficticio', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDays(30)->toDateString()])->assertSessionHasNoErrors();
        $recipe = DB::table('recetas')->where('numero', 'R-NUEVA-CUOTA')->value('id');
        $this->post('/mostrador/recetas/'.$recipe.'/productos', ['productos' => [$product]])->assertSessionHasNoErrors();
        $this->post('/mostrador/cuotas', ['paciente_id' => $patient, 'producto_id' => $product, 'programa_id' => $program, 'periodo' => now()->format('Y-m'), 'cantidad_mensual' => 3])->assertSessionHasNoErrors();
        $this->post('/mostrador', ['solicitud_id' => (string) Str::uuid(), 'paciente_id' => $patient, 'receta_id' => $recipe, 'establecimiento_id' => $site, 'lineas' => [['producto_id' => $product, 'programa_id' => $program, 'cantidad' => 1]]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cuotas_paciente', ['paciente_id' => $patient, 'producto_id' => $product, 'cantidad_mensual' => 3, 'cantidad_usada' => 1]);
        $this->assertDatabaseHas('dispensaciones', ['paciente_id' => $patient, 'receta_id' => $recipe, 'estado' => 'CONFIRMADA']);
        $this->assertDatabaseHas('existencias', ['establecimiento_id' => $site, 'lote_id' => DB::table('lotes')->where('producto_id', $product)->where('numero_lote', 'DEMO-A-PROXIMO')->value('id'), 'cantidad' => 5]);
        $this->assertDatabaseHas('existencias', ['establecimiento_id' => $site, 'lote_id' => DB::table('lotes')->where('producto_id', $product)->where('numero_lote', 'DEMO-A-VENCIDO')->value('id'), 'cantidad' => 4]);
    }
}
