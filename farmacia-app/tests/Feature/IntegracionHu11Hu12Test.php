<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegracionHu11Hu12Test extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_y_quimico_acceden_a_reportes_y_los_otros_roles_no(): void
    {
        foreach ([UserRole::Administrador, UserRole::QuimicoFarmaceutico] as $rol) {
            $user = User::factory()->create(['role' => $rol]);
            $this->actingAs($user)->get('/dashboard')->assertOk();
            $this->get('/reportes')->assertOk();
            $this->get('/reportes/pdf')->assertOk();
            $this->get('/reportes/excel')->assertOk();
        }
        foreach ([UserRole::TecnicoFarmacia, UserRole::Vendedor] as $rol) {
            $this->actingAs(User::factory()->create(['role' => $rol]))->get('/reportes')->assertForbidden();
        }
    }

    public function test_quimico_conserva_acceso_a_las_historias_integradas(): void
    {
        $user = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $this->actingAs($user)->get('/carro-paro')->assertOk();
        $this->get('/controlados')->assertOk();
        $this->get('/autorizaciones')->assertOk();
    }
}
