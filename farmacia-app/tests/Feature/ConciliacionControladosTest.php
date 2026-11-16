<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\LibroControladosService;
use Database\Seeders\UsuariosPruebaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConciliacionControladosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cuenta_qf_de_prueba_abre_y_concilia_con_clave(): void
    {
        $this->seed(UsuariosPruebaSeeder::class);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Controlados demo']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Controlado demo', 'codigo_barras' => 'QF-APERTURA-1', 'categoria_id' => $categoria, 'controlado' => true]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'QF-DEMO', 'nombre' => 'Centro demo']);
        $lote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'QF-LOTE', 'fecha_vencimiento' => today()->addYear()->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 4]);

        $this->post('/login', ['rut' => '90.000.004-9', 'password' => 'PruebaQuimico2026!'])->assertRedirect('/dashboard');
        $this->post('/controlados/apertura', ['producto_id' => $producto, 'saldo' => 4, 'observacion' => 'Conteo de muestra', 'password' => 'PruebaQuimico2026!'])->assertRedirect('/controlados')->assertSessionHasNoErrors();
        DB::table('existencias')->where('lote_id', $lote)->update(['cantidad' => 6]);
        $this->post('/controlados/conciliar', ['producto_id' => $producto, 'lote_id' => $lote, 'saldo_esperado' => 4, 'stock_esperado' => 6, 'motivo' => 'Revisión de muestra', 'password' => 'PruebaQuimico2026!'])->assertRedirect('/controlados')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('controlados_aperturas', ['producto_id' => $producto, 'saldo_inicial' => 4]);
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $producto, 'tipo' => 'CORRECCION', 'cantidad' => 2, 'saldo_resultante' => 6]);
        $this->assertDatabaseHas('controlados_conciliaciones', ['saldo_anterior' => 4, 'stock_observado' => 6]);
    }

    public function test_qf_concilia_apertura_con_remesa_sin_modificar_stock_o_historial(): void
    {
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Controlados']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Muestra', 'codigo_barras' => 'CON-001', 'categoria_id' => $categoria, 'controlado' => true]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'CON', 'nombre' => 'Centro']);
        $lote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L1', 'fecha_vencimiento' => today()->addYear()->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 5]);
        app(LibroControladosService::class)->abrir($producto, 5, 'Conteo inicial', $qf, 'clave-prueba-segura');
        $remesa = DB::table('remesas')->insertGetId(['guia_despacho' => 'R-1', 'establecimiento_id' => $establecimiento, 'usuario_id' => $tecnico->id, 'fecha_recepcion' => today(), 'estado' => 'CONFIRMADA']);
        $detalle = DB::table('remesa_detalle')->insertGetId(['remesa_id' => $remesa, 'lote_id' => $lote, 'cantidad_despachada' => 3, 'cantidad_recibida' => 3]);
        DB::table('existencias')->where('lote_id', $lote)->update(['cantidad' => 8]);
        $this->actingAs($qf)->get('/controlados')->assertOk()->assertSee('Conciliar diferencia')->assertSee('R-1');
        $otroLote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L2', 'fecha_vencimiento' => today()->addYear()->toDateString()]);
        $this->post('/controlados/conciliar', ['producto_id' => $producto, 'lote_id' => $otroLote, 'saldo_esperado' => 5, 'stock_esperado' => 8, 'motivo' => 'Lote incorrecto', 'remesa_detalle_id' => $detalle, 'password' => 'clave-prueba-segura'])->assertSessionHasErrors('remesa_detalle_id');
        $this->assertDatabaseCount('controlados_conciliaciones', 0);
        $this->post('/controlados/conciliar', ['producto_id' => $producto, 'lote_id' => $lote, 'saldo_esperado' => 5, 'stock_esperado' => 8, 'motivo' => 'Recepción revisada', 'remesa_detalle_id' => $detalle, 'password' => 'clave-prueba-segura'])->assertRedirect('/controlados')->assertSessionHasNoErrors();
        $id = DB::table('libro_controlados')->value('id');
        $this->assertDatabaseHas('libro_controlados', ['id' => $id, 'tipo' => 'CORRECCION', 'cantidad' => 3, 'saldo_resultante' => 8, 'corrige_id' => null, 'qf_usuario_id' => $qf->id]);
        $this->assertDatabaseHas('controlados_conciliaciones', ['libro_id' => $id, 'remesa_detalle_id' => $detalle, 'saldo_anterior' => 5, 'stock_observado' => 8]);
        $this->assertDatabaseHas('controlados_aperturas', ['producto_id' => $producto, 'saldo_inicial' => 5]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 8]);
        $this->get('/controlados')->assertOk()->assertSee('Recepción revisada')->assertSee('Remesa R-1');
        $this->post('/controlados/conciliar', ['producto_id' => $producto, 'lote_id' => $lote, 'saldo_esperado' => 5, 'stock_esperado' => 8, 'motivo' => 'Reintento', 'password' => 'clave-prueba-segura'])->assertSessionHasErrors('conciliacion');
        $this->assertDatabaseCount('controlados_conciliaciones', 1);
        $this->actingAs($tecnico)->post('/controlados/conciliar', [])->assertForbidden();
        $this->expectException(QueryException::class);
        DB::table('controlados_conciliaciones')->where('libro_id', $id)->delete();
    }
}
