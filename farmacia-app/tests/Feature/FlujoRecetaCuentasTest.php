<?php

namespace Tests\Feature;

use Database\Seeders\DemoMostradorSeeder;
use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FlujoRecetaCuentasTest extends TestCase
{
    use RefreshDatabase;

    public function test_tecnico_registra_receta_antigua_y_vendedor_dispensa_solo_producto_prescrito(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);
        $this->seed(DemoMostradorSeeder::class);
        $paciente = DB::table('pacientes')->where('rut', '12345678-5')->value('id');
        $receta = DB::table('recetas')->where('paciente_id', $paciente)->value('id');
        $producto = DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->value('id');
        DB::table('receta_productos')->where('receta_id', $receta)->delete();
        $otro = DB::table('productos')->insertGetId(['categoria_id' => DB::table('categorias')->value('id'), 'nombre' => 'Producto no prescrito', 'codigo_barras' => 'NO-PRESCRITO']);

        $this->post('/login', ['rut' => '90.000.002-2', 'password' => 'PruebaTecnico2026!'])->assertRedirect('/dashboard');
        $this->post('/mostrador/buscar', ['rut' => '12.345.678-5'])->assertRedirect('/mostrador');
        $this->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertRedirect('/mostrador')->assertSessionHasNoErrors();
        $this->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$otro]])->assertRedirect('/mostrador')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receta_productos', ['receta_id' => $receta, 'producto_id' => $otro]);
        $this->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertRedirect('/mostrador')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('receta_productos', ['receta_id' => $receta, 'producto_id' => $producto]);
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', ['rut' => '90.000.003-0', 'password' => 'PruebaVendedor2026!'])->assertRedirect('/dashboard');
        $this->post('/mostrador/buscar', ['rut' => '12.345.678-5'])->assertRedirect('/mostrador');
        $base = ['solicitud_id' => (string) Str::uuid(), 'paciente_id' => $paciente, 'receta_id' => $receta, 'establecimiento_id' => DB::table('establecimientos')->where('codigo', 'DEMO-HU07')->value('id')];
        $programa = DB::table('programas_salud')->where('codigo', 'GES')->value('id');
        $this->from('/mostrador')->post('/mostrador', [...$base, 'lineas' => [['producto_id' => $otro, 'programa_id' => $programa, 'cantidad' => 1]]])->assertSessionHasErrors('receta_id');
        $this->assertDatabaseCount('dispensaciones', 0);
        $this->post('/mostrador', [...$base, 'lineas' => [['producto_id' => $producto, 'programa_id' => $programa, 'cantidad' => 2]]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('dispensaciones', ['paciente_id' => $paciente, 'estado' => 'CONFIRMADA']);
        $this->assertDatabaseHas('cuotas_paciente', ['paciente_id' => $paciente, 'producto_id' => $producto, 'cantidad_usada' => 2]);
    }
}
