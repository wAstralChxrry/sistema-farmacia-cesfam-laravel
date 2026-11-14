<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarrosSeparadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_tecnico_controla_insumos_por_carro_y_se_generan_alertas(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $datos = ['cantidad_actual' => 1, 'cantidad_minima' => 2, 'fecha_vencimiento' => today()->addDays(10)->toDateString()];
        $this->actingAs($tecnico)->post('/carro-paro/insumos', [...$datos, 'nombre' => 'Insumo de paro', 'tipo_carro' => 'PARO'])->assertRedirect();
        $this->post('/carro-paro/insumos', [...$datos, 'nombre' => 'Insumo de tratamiento', 'tipo_carro' => 'TRATAMIENTO'])->assertRedirect();
        $this->assertDatabaseHas('insumos_carro_paro', ['nombre' => 'Insumo de tratamiento', 'tipo_carro' => 'TRATAMIENTO']);
        $this->assertDatabaseCount('alertas', 4);
        $this->get('/carro-paro?carro=TRATAMIENTO')->assertOk()->assertSee('Insumo de tratamiento')->assertDontSee('Insumo de paro');
        $this->get('/carro-paro?carro=PARO')->assertOk()->assertSee('Insumo de paro')->assertDontSee('Insumo de tratamiento');
        $this->post('/carro-paro/insumos', [...$datos, 'nombre' => 'Inválido', 'tipo_carro' => 'OTRO'])->assertSessionHasErrors('tipo_carro');
    }
}
