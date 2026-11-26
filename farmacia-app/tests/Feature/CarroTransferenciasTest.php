<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DemoEscenariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CarroTransferenciasTest extends TestCase
{
    use RefreshDatabase;

    public function test_traslado_usa_fefo_y_registra_lotes_movimientos_y_reintento_idempotente(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->seed(DemoEscenariosSeeder::class);
        $producto = DB::table('productos')->where('codigo_barras', 'DEMO-ESC-A')->value('id');
        $site = DB::table('establecimientos')->where('codigo', 'DEMO-ESCENARIOS')->value('id');
        $data = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'tipo_carro' => 'PARO', 'cantidad' => 8, 'cantidad_minima' => 7];
        $this->actingAs($tecnico)->post('/carro-paro/insumos', $data)->assertSessionHasNoErrors()->assertSessionHas('status', 'Traspaso desde inventario registrado por lote.');
        $this->post('/carro-paro/insumos', $data)->assertSessionHasNoErrors();
        $this->post('/carro-paro/insumos', [...$data, 'cantidad' => 7])->assertSessionHasErrors('solicitud_id');
        DB::table('productos')->where('id', $producto)->update(['activo' => false]);
        $this->post('/carro-paro/insumos', $data)->assertSessionHasNoErrors();
        DB::table('productos')->where('id', $producto)->update(['activo' => true]);
        $lotes = DB::table('lotes')->where('producto_id', $producto)->pluck('id', 'numero_lote');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lotes['DEMO-A-PROXIMO'], 'cantidad' => 0]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lotes['DEMO-A-VIGENTE'], 'cantidad' => 7]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lotes['DEMO-A-VENCIDO'], 'cantidad' => 4]);
        $this->assertDatabaseHas('insumos_carro_paro', ['producto_id' => $producto, 'lote_id' => $lotes['DEMO-A-PROXIMO'], 'cantidad_actual' => 6]);
        $this->assertDatabaseHas('insumos_carro_paro', ['producto_id' => $producto, 'lote_id' => $lotes['DEMO-A-VIGENTE'], 'cantidad_actual' => 2]);
        $this->assertSame(2, DB::table('movimientos_stock')->where('tipo', 'carro_salida')->count());
        $this->assertSame(8, (int) DB::table('movimientos_stock')->where('tipo', 'carro_salida')->sum('cantidad'));
        $this->assertSame(2, DB::table('audit_events')->where('event_key', 'carro.traspasado')->count());
        $this->assertDatabaseMissing('alertas', ['tipo' => 'CARRO_STOCK', 'producto_id' => $producto, 'estado' => 'ACTIVA']);
        $insumo = DB::table('insumos_carro_paro')->where('lote_id', $lotes['DEMO-A-PROXIMO'])->first();
        $this->put('/carro-paro/insumos/'.$insumo->id, ['nombre' => $insumo->nombre, 'cantidad_minima' => 9])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'CARRO_STOCK')->where('producto_id', $producto)->where('establecimiento_id', $site)->where('estado', 'ACTIVA')->count());
        $this->post('/carro-paro/insumos/'.$insumo->id.'/ajustar', ['cantidad_actual' => 1, 'cantidad_anterior' => 3, 'motivo' => 'Conteo anterior'])->assertSessionHasErrors('cantidad_actual');
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $insumo->id, 'cantidad_actual' => 6]);
        $this->get('/carro-paro')->assertOk()->assertSee('DEMO-A-PROXIMO');
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get('/alertas?tipo=CARRO_STOCK&producto_id='.$producto.'&establecimiento_id='.$site)->assertOk()->assertSee('Producto ficticio A')->assertSee('Carro de Paro');
    }

    public function test_faltante_vencido_controlado_y_rutas_manuales_no_crean_stock(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->seed(DemoEscenariosSeeder::class);
        $producto = DB::table('productos')->where('codigo_barras', 'DEMO-ESC-A')->value('id');
        $site = DB::table('establecimientos')->where('codigo', 'DEMO-ESCENARIOS')->value('id');
        $data = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'tipo_carro' => 'TRATAMIENTO', 'cantidad' => 16, 'cantidad_minima' => 0];
        $this->actingAs($tecnico)->post('/carro-paro/insumos', $data)->assertSessionHasErrors('cantidad');
        $this->assertDatabaseCount('traspasos_carro', 0);
        $this->assertDatabaseMissing('movimientos_stock', ['tipo' => 'carro_salida']);
        DB::table('productos')->where('id', $producto)->update(['controlado' => true]);
        $this->post('/carro-paro/insumos', [...$data, 'cantidad' => 1])->assertSessionHasErrors('producto_id');
        $this->post('/carro-paro/insumos', ['nombre' => 'Sin catálogo', 'cantidad_actual' => 10, 'cantidad_minima' => 1, 'fecha_vencimiento' => today()->toDateString()])->assertSessionHasErrors('producto_id');
        $legacy = DB::table('insumos_carro_paro')->insertGetId(['tipo_carro' => 'PARO', 'nombre' => 'Registro previo', 'cantidad_actual' => 2, 'cantidad_minima' => 1, 'fecha_vencimiento' => today()->addDays(10)->toDateString()]);
        $this->post('/carro-paro/insumos/'.$legacy.'/reponer', ['cantidad' => 1, 'fecha_vencimiento' => today()->addDays(10)->toDateString()])->assertSessionHasErrors('insumo');
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $legacy, 'cantidad_actual' => 2]);
    }
}
