<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Hu04RemesasTest extends TestCase
{
    use RefreshDatabase;

    private function datos(): array
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Prueba', 'created_at' => now(), 'updated_at' => now()]);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto ficticio', 'categoria_id' => $categoria, 'codigo_barras' => '1234', 'stock_minimo' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'E1', 'nombre' => 'Centro ficticio', 'created_at' => now(), 'updated_at' => now()]);

        return ['guia_despacho' => 'G-1', 'establecimiento_id' => $establecimiento, 'fecha_recepcion' => '2026-11-12', 'detalles' => [[
            'producto_id' => $producto, 'numero_lote' => 'L-1', 'fecha_vencimiento' => '2030-01-01', 'cantidad_despachada' => 10, 'cantidad_recibida' => 10,
        ]]];
    }

    public function test_remesa_rechaza_producto_desactivado_y_conserva_recepcion_anterior(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $this->actingAs($tecnico)->post('/remesas', $data)->assertRedirect('/remesas');
        $remesa = DB::table('remesas')->where('guia_despacho', 'G-1')->value('id');
        DB::table('productos')->where('id', $data['detalles'][0]['producto_id'])->update(['activo' => false]);
        $data['guia_despacho'] = 'G-2';
        $this->post('/remesas', $data)->assertSessionHasErrors('detalles.0.producto_id');
        $this->assertDatabaseCount('remesas', 1);
        $this->assertDatabaseCount('movimientos_stock', 1);
        $this->get('/remesas/'.$remesa)->assertOk()->assertSee('Producto ficticio');
        $this->get('/remesas/nueva')->assertOk()->assertDontSee('Producto ficticio');
    }

    public function test_recepcion_confirma_stock_movimiento_e_historial(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();

        $this->actingAs($tecnico)->post('/remesas', $data)->assertRedirect('/remesas');

        $remesa = DB::table('remesas')->where('guia_despacho', 'G-1')->first();
        $detalle = DB::table('remesa_detalle')->where('remesa_id', $remesa->id)->first();
        $this->assertDatabaseHas('existencias', ['lote_id' => $detalle->lote_id, 'establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => 'BODEGA', 'cantidad' => 10]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $detalle->lote_id, 'cantidad' => 10, 'referencia_tipo' => 'remesa_detalle', 'referencia_id' => $detalle->id]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'shipment.received', 'entidad_id' => $remesa->id]);
        $this->get('/remesas/'.$remesa->id)->assertOk()->assertSee('G-1')->assertSee('L-1');
    }

    public function test_rechaza_diferencia_sin_observacion_y_datos_obligatorios(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $data['detalles'][0]['cantidad_recibida'] = 8;
        $data['detalles'][0]['numero_lote'] = '';
        $data['detalles'][0]['fecha_vencimiento'] = '';

        $this->actingAs($tecnico)->post('/remesas', $data)->assertSessionHasErrors(['detalles.0.numero_lote', 'detalles.0.fecha_vencimiento', 'detalles.0.observacion']);

        $this->assertDatabaseCount('remesas', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_permite_diferencia_con_observacion_y_rechaza_guia_duplicada(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $data['detalles'][0]['cantidad_recibida'] = 8;
        $data['detalles'][0]['observacion'] = 'Faltan dos unidades';

        $this->actingAs($tecnico)->post('/remesas', $data)->assertRedirect('/remesas');
        $this->post('/remesas', $data)->assertSessionHasErrors('guia_despacho');

        $this->assertDatabaseHas('remesa_detalle', ['cantidad_despachada' => 10, 'cantidad_recibida' => 8, 'observacion' => 'Faltan dos unidades']);
        $this->assertDatabaseCount('remesas', 1);
    }

    public function test_roles_no_autorizados_no_pueden_recibir(): void
    {
        foreach ([UserRole::Administrador, UserRole::Vendedor, UserRole::QuimicoFarmaceutico] as $role) {
            $usuario = User::factory()->create(['role' => $role]);
            $this->actingAs($usuario)->get('/remesas')->assertForbidden();
            $this->post('/remesas', [])->assertForbidden();
        }
        $this->assertDatabaseCount('remesas', 0);
    }

    public function test_segunda_remesa_suma_al_stock_existente(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $this->actingAs($tecnico)->post('/remesas', $data)->assertRedirect('/remesas');
        $data['guia_despacho'] = 'G-2';
        $data['detalles'][0]['cantidad_despachada'] = 5;
        $data['detalles'][0]['cantidad_recibida'] = 5;

        $this->post('/remesas', $data)->assertRedirect('/remesas');

        $this->assertDatabaseHas('existencias', ['establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => 'BODEGA', 'cantidad' => 15]);
        $this->assertDatabaseCount('lotes', 1);
        $this->assertDatabaseCount('movimientos_stock', 2);
    }

    public function test_lote_con_vencimiento_conflictivo_revierte_la_remesa_completa(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $this->actingAs($tecnico)->post('/remesas', $data)->assertRedirect('/remesas');
        $data['guia_despacho'] = 'G-2';
        $data['detalles'][0]['fecha_vencimiento'] = '2031-01-01';

        $this->post('/remesas', $data)->assertSessionHasErrors('detalles.0.fecha_vencimiento');

        $this->assertDatabaseCount('remesas', 1);
        $this->assertDatabaseHas('existencias', ['cantidad' => 10]);
        $this->assertDatabaseCount('movimientos_stock', 1);
    }

    public function test_tecnico_puede_abrir_el_formulario_y_el_historial(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->datos();

        $this->actingAs($tecnico)->get('/remesas/nueva')->assertOk()->assertSee('Producto ficticio');
        $this->get('/remesas')->assertOk()->assertSee('Nueva recepción');
    }

    public function test_lote_repetido_en_la_misma_remesa_revierte_los_movimientos(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $data['detalles'][] = $data['detalles'][0];

        $this->actingAs($tecnico)->post('/remesas', $data)->assertSessionHasErrors('detalles.1.numero_lote');

        $this->assertDatabaseCount('remesas', 0);
        $this->assertDatabaseCount('lotes', 0);
        $this->assertDatabaseCount('existencias', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_recepcion_con_cero_unidades_registra_la_diferencia_sin_movimiento(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $data = $this->datos();
        $data['detalles'][0]['cantidad_recibida'] = 0;
        $data['detalles'][0]['observacion'] = 'No se recibió el producto';

        $this->actingAs($tecnico)->post('/remesas', $data)->assertRedirect('/remesas');

        $this->assertDatabaseHas('remesa_detalle', ['cantidad_despachada' => 10, 'cantidad_recibida' => 0]);
        $this->assertDatabaseCount('existencias', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_usuario_sin_sesion_es_redirigido_al_login(): void
    {
        $this->get('/remesas')->assertRedirect('/login');
    }
}
