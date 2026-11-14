<?php

namespace Tests\Feature;

use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FlujoTecnicoIntegradoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tecnico_recibe_traspasa_y_prepara_unidosis_con_trazabilidad(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Categoría de prueba']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto de prueba', 'concentracion' => '500 mg', 'codigo_barras' => 'TECNICO-001', 'categoria_id' => $categoria, 'controlado' => false, 'stock_minimo' => 0]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'TEST-TEC', 'nombre' => 'Centro de prueba']);
        $vence = today()->addDays(90)->toDateString();

        $this->post('/login', ['rut' => '90.000.002-2', 'password' => 'PruebaTecnico2026!'])->assertRedirect('/dashboard');
        $this->get('/remesas/nueva')->assertOk();
        $this->post('/remesas', [
            'guia_despacho' => 'GUIA-TEST', 'establecimiento_id' => $establecimiento, 'fecha_recepcion' => today()->toDateString(),
            'detalles' => [['producto_id' => $producto, 'numero_lote' => 'LOTE-TEST', 'fecha_vencimiento' => $vence, 'cantidad_despachada' => 10, 'cantidad_recibida' => 9, 'observacion' => 'Falta una unidad']],
        ])->assertRedirect('/remesas')->assertSessionHasNoErrors();

        $lote = DB::table('lotes')->where('producto_id', $producto)->value('id');
        $this->assertNotNull($lote);
        $this->post('/inventario/traspasos', ['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'cantidad' => 5])->assertRedirect('/inventario')->assertSessionHasNoErrors();
        $this->post('/unidosis', ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'VITRINA', 'cantidad' => 2, 'fecha_vencimiento' => today()->addDays(30)->toDateString()])->assertRedirect('/carro-paro')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'ubicacion' => 'BODEGA', 'cantidad' => 4]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'ubicacion' => 'VITRINA', 'cantidad' => 3]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lote, 'tipo' => 'recepcion_remesa', 'cantidad' => 9]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lote, 'tipo' => 'traspaso_salida', 'cantidad' => 5]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lote, 'tipo' => 'unidosis_salida', 'cantidad' => 2]);
        $id = DB::table('unidosis')->where('lote_id', $lote)->value('id');
        $this->assertNotNull($id);
        $this->get('/unidosis/'.$id.'/rotulo')->assertOk()->assertSee('LOTE-TEST')->assertSee('Producto de prueba');
    }
}
