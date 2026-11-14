<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosPruebaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_cuentas_y_permite_repetir_sin_duplicarlas(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);
        $this->seed(UsuariosPruebaSeeder::class);
        $this->assertSame(5, User::count());
        $this->assertSame(UserRole::QuimicoFarmaceutico, User::where('rut', '90000004-9')->firstOrFail()->role);
        $this->post('/login', ['rut' => '90.000.001-4', 'password' => 'PruebaAdmin2026!'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_no_modifica_cuentas_existentes_con_el_mismo_rut(): void
    {
        User::factory()->create(['rut' => '90000001-4', 'name' => 'Cuenta existente']);
        try {
            $this->seed(UsuariosPruebaSeeder::class);
            $this->fail('Debió rechazar el RUT ya ocupado.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ya pertenece a otra cuenta', $e->getMessage());
        }
        $this->assertSame('Cuenta existente', User::where('rut', '90000001-4')->value('name'));
        $this->assertSame(1, User::count());
    }
}
