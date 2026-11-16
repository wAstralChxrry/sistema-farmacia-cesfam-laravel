<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProteccionCsrfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel omite CSRF en pruebas; aquí se mantiene activo para probar la ruta web.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    public function test_rechaza_inicio_de_sesion_sin_token_csrf(): void
    {
        $this->post('/login', ['rut' => '', 'password' => ''])->assertStatus(419);
    }

    public function test_rechaza_inicio_de_sesion_con_token_csrf_incorrecto(): void
    {
        $this->withSession(['_token' => str_repeat('a', 40)])
            ->post('/login', ['_token' => str_repeat('b', 40), 'rut' => '', 'password' => ''])
            ->assertStatus(419);
    }

    public function test_acepta_token_csrf_valido_y_continua_con_la_validacion(): void
    {
        $token = str_repeat('a', 40);

        $this->withSession(['_token' => $token])
            ->from('/login')
            ->post('/login', ['_token' => $token, 'rut' => '', 'password' => ''])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['rut', 'password']);
    }

    public function test_protege_cierre_de_sesion_y_acepta_token_valido(): void
    {
        $user = User::factory()->create();
        $token = str_repeat('a', 40);
        $this->actingAs($user)->withSession(['_token' => $token]);

        $this->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout', ['_token' => $token])->assertRedirect('/');
        $this->assertGuest();
    }
}
