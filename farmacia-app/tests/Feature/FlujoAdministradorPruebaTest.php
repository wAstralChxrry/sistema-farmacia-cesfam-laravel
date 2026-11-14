<?php

namespace Tests\Feature;

use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlujoAdministradorPruebaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_de_prueba_accede_a_sus_modulos_y_puede_cerrar_sesion(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);
        $this->get('/login')->assertOk();
        $this->post('/login', ['rut' => '90.000.001-4', 'password' => 'PruebaAdmin2026!'])->assertRedirect('/dashboard');

        foreach ([
            '/dashboard' => 'Estado de la farmacia',
            '/users' => 'Usuarios',
            '/productos' => 'Productos',
            '/inventario' => 'Inventario',
            '/pedidos' => 'Pedidos',
            '/alertas' => 'Alertas',
            '/controlados' => 'Libro de controlados',
            '/reportes' => 'Reportes',
            '/auditoria' => 'Auditoría',
        ] as $ruta => $texto) {
            $this->get($ruta)->assertOk()->assertSee($texto);
        }

        $this->post('/logout')->assertRedirect('/');
        $this->get('/users')->assertRedirect('/login');
    }
}
