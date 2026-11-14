<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoMostradorSeeder;
use Database\Seeders\DemoProgramasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoProgramasTest extends TestCase
{
    use RefreshDatabase;

    public function test_muestras_auge_y_cronico_tienen_receta_y_cuota_del_periodo(): void
    {
        $vendedor = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->seed(DemoMostradorSeeder::class);
        $this->seed(DemoProgramasSeeder::class);
        foreach (['90000101-0' => 'AUGE', '90000102-9' => 'CRONICO'] as $rut => $codigo) {
            $paciente = DB::table('pacientes')->where('rut', $rut)->value('id');
            $programa = DB::table('programas_salud')->where('codigo', $codigo)->value('id');
            $this->assertDatabaseHas('cuotas_paciente', ['paciente_id' => $paciente, 'programa_id' => $programa, 'periodo' => now()->format('Y-m'), 'cantidad_usada' => 0]);
            $this->assertDatabaseHas('recetas', ['paciente_id' => $paciente, 'tipo' => 'ESTANDAR']);
            $this->actingAs($vendedor)->post('/mostrador/buscar', ['rut' => $rut])->assertRedirect('/mostrador');
            $this->get('/mostrador')->assertOk()->assertSee($codigo);
        }
    }

    public function test_no_sobrescribe_paciente_existente(): void
    {
        User::factory()->create();
        $this->seed(DemoMostradorSeeder::class);
        DB::table('pacientes')->insert(['rut' => '90000102-9', 'nombre' => 'Existente', 'telefono' => '000000000']);
        try {
            $this->seed(DemoProgramasSeeder::class);
            $this->fail('Debe rechazar una colisión de RUT.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('ya existe', $exception->getMessage());
        }
        $this->assertDatabaseHas('pacientes', ['rut' => '90000102-9', 'nombre' => 'Existente']);
        $this->assertDatabaseMissing('pacientes', ['rut' => '90000101-0']);
    }
}
