<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AlertaService;
use App\Services\DashboardIndicadoresService;
use App\Services\PedidoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Hu05Hu06ReposicionTest extends TestCase
{
    use RefreshDatabase;

    public function test_producto_inactivo_no_se_pide_ni_se_incluye_en_indicadores_de_stock(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Prueba']);
        $producto = DB::table('productos')->insertGetId(['categoria_id' => $categoria, 'nombre' => 'Inactivo de prueba', 'codigo_barras' => 'INACT-05', 'stock_minimo' => 10]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'E05', 'nombre' => 'Centro']);
        $data = ['establecimiento_id' => $establecimiento, 'detalles' => [['producto_id' => $producto, 'cantidad' => 5, 'sugerencia_original' => 10]]];
        $this->actingAs($admin)->post('/pedidos', $data)->assertRedirect();
        $pedido = DB::table('pedidos')->first();
        app(AlertaService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['producto_id' => $producto, 'tipo' => 'STOCK', 'estado' => 'ACTIVA']);
        DB::table('productos')->where('id', $producto)->update(['activo' => false]);
        app(AlertaService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['producto_id' => $producto, 'tipo' => 'STOCK', 'estado' => 'SUPERADA']);
        $this->post('/pedidos', $data)->assertSessionHasErrors('detalles');
        $this->assertDatabaseCount('pedidos', 1);
        $this->get('/pedidos/'.$pedido->id)->assertOk()->assertSee('Inactivo de prueba');
        $this->get('/pedidos/nuevo?establecimiento='.$establecimiento)->assertOk()->assertDontSee('Inactivo de prueba');
        $this->assertSame([], app(PedidoService::class)->propuesta($establecimiento));
        $indicadores = app(DashboardIndicadoresService::class)->obtener();
        $this->assertFalse($indicadores['productos']->contains('id', $producto));
        $this->assertFalse($indicadores['quiebres']->contains('id', $producto));
    }

    public function test_administrador_confirma_cantidad_editada_consulta_historial_e_imprime_orden(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Medicamentos ficticios']);
        $product = DB::table('productos')->insertGetId(['categoria_id' => $category, 'nombre' => 'Producto ficticio', 'codigo_barras' => 'RF07-1', 'stock_minimo' => 10]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'RF07', 'nombre' => 'Centro ficticio']);

        $this->actingAs($admin)->get('/pedidos/nuevo?establecimiento='.$site)->assertOk()->assertSee('Producto ficticio');
        $this->post('/pedidos', ['establecimiento_id' => $site, 'detalles' => [[
            'producto_id' => $product, 'cantidad' => 12, 'sugerencia_original' => 10,
        ]]])->assertRedirect();

        $pedido = DB::table('pedidos')->first();
        $this->assertNotNull($pedido);
        $this->assertSame('EMITIDO', $pedido->estado);
        $this->assertDatabaseHas('pedido_detalle', ['pedido_id' => $pedido->id, 'producto_id' => $product, 'cantidad_sugerida' => 10, 'cantidad_pedida' => 12]);
        $this->get('/pedidos')->assertOk()->assertSee($pedido->numero_orden);
        $this->get('/pedidos/'.$pedido->id)->assertOk()->assertSee('Centro ficticio')->assertSee('Producto ficticio')->assertSee('12');
        $this->get('/pedidos/'.$pedido->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs(User::factory()->create(['role' => UserRole::Vendedor]))->get('/pedidos/'.$pedido->id.'/pdf')->assertForbidden();
    }

    public function test_propuesta_y_alertas_usan_minimo_consumo_y_solo_stock_vigente_sin_configuracion(): void
    {
        $user = User::factory()->create();
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Prueba']);
        $product = DB::table('productos')->insertGetId(['categoria_id' => $category, 'nombre' => 'Medicamento', 'codigo_barras' => 'HU0506', 'stock_minimo' => 10]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'E1', 'nombre' => 'Centro']);
        $otherSite = DB::table('establecimientos')->insertGetId(['codigo' => 'E2', 'nombre' => 'Otro centro']);
        $valid = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'Vigente', 'fecha_vencimiento' => today()->addDays(10)]);
        $expired = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'Vencido', 'fecha_vencimiento' => today()->subDay()]);
        DB::table('existencias')->insert([
            ['lote_id' => $valid, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 4],
            ['lote_id' => $expired, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 50],
        ]);
        foreach ([['dispensacion_salida', 12, now()->subDays(5)], ['unidosis_salida', 3, now()->subDays(5)], ['traspaso_salida', 90, now()->subDays(5)], ['traspaso_entrada', 90, now()->subDays(5)], ['unidosis_salida', 50, now()->subDays(40)]] as [$type, $amount, $date]) {
            DB::table('movimientos_stock')->insert(['lote_id' => $valid, 'establecimiento_id' => $site, 'user_id' => $user->id, 'ubicacion' => 'VITRINA', 'tipo' => $type, 'cantidad' => $amount, 'created_at' => $date]);
        }

        $proposal = app(PedidoService::class)->propuesta($site);
        $this->assertCount(1, $proposal);
        $this->assertSame(4, $proposal[0]['stock']);
        $this->assertSame(15, $proposal[0]['consumo']);
        $this->assertSame(11, $proposal[0]['sugerido']);
        $order = DB::table('pedidos')->insertGetId(['numero_orden' => 'P-1', 'establecimiento_id' => $site, 'usuario_id' => $user->id, 'fecha_emision' => today(), 'estado' => 'EMITIDO']);
        DB::table('pedido_detalle')->insert(['pedido_id' => $order, 'producto_id' => $product, 'cantidad_sugerida' => 11, 'cantidad_pedida' => 3]);
        $this->assertSame(8, app(PedidoService::class)->propuesta($site)[0]['sugerido']);

        app(AlertaService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['tipo' => 'STOCK', 'establecimiento_id' => $site, 'producto_id' => $product, 'estado' => 'ACTIVA']);
        $this->assertDatabaseHas('alertas', ['tipo' => 'STOCK', 'establecimiento_id' => $otherSite, 'producto_id' => $product, 'estado' => 'ACTIVA']);
        $this->assertDatabaseHas('alertas', ['tipo' => 'VENCIMIENTO', 'establecimiento_id' => $site, 'lote_id' => $valid]);
        app(AlertaService::class)->revisar();
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'STOCK')->where('establecimiento_id', $site)->count());

        DB::table('existencias')->where('lote_id', $valid)->update(['cantidad' => 10]);
        app(AlertaService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['tipo' => 'STOCK', 'establecimiento_id' => $site, 'producto_id' => $product, 'estado' => 'ACTIVA']);
        DB::table('existencias')->where('lote_id', $valid)->update(['cantidad' => 11]);
        app(AlertaService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['tipo' => 'STOCK', 'establecimiento_id' => $site, 'producto_id' => $product, 'estado' => 'SUPERADA']);
    }
}
