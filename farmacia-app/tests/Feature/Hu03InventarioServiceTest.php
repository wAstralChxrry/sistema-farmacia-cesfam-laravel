<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Hu03InventarioServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_permisos_de_consulta_y_traspaso_se_controlan_en_el_servidor(): void
    {
        foreach ([UserRole::Administrador, UserRole::TecnicoFarmacia, UserRole::QuimicoFarmaceutico] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/inventario')->assertOk();
            $response = $this->post('/inventario/traspasos', []);
            if ($role === UserRole::QuimicoFarmaceutico) {
                $response->assertForbidden();
                $this->assertDatabaseHas('audit_events', ['event_key' => 'authorization.denied', 'actor_user_id' => $user->id]);
            } else {
                $response->assertSessionHasErrors(['lote_id', 'establecimiento_id', 'cantidad']);
            }
        }
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($seller)->get('/inventario')->assertForbidden();
        $this->post('/inventario/traspasos', [])->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'authorization.denied', 'actor_user_id' => $seller->id]);
    }

    public function test_fefo_y_traspaso_conservan_el_stock_y_registran_ambos_movimientos(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 8));
        $user = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($user)->post('/categorias', ['nombre' => 'Prueba']);
        $category = DB::table('categorias')->value('id');
        $this->post('/productos', ['nombre' => 'Producto', 'categoria_id' => $category, 'codigo_barras' => '123', 'stock_minimo' => 0]);
        $product = DB::table('productos')->value('id');
        $this->post('/establecimientos', ['codigo' => 'E1', 'nombre' => 'Centro']);
        $site = DB::table('establecimientos')->value('id');
        foreach ([['VENCIDO', '2026-11-07'], ['POSTERIOR', '2027-01-01'], ['PRIMERO', '2026-11-08']] as [$number, $date]) {
            $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => $number, 'fecha_vencimiento' => $date, 'ubicacion' => 'BODEGA', 'cantidad' => 10]);
        }
        $service = app(InventarioService::class);
        $lot = $service->proponerLote($product, $site, 'BODEGA');
        $this->assertSame('PRIMERO', $lot->numero_lote);
        $this->post('/inventario/traspasos', ['lote_id' => $lot->id, 'establecimiento_id' => $site, 'cantidad' => 4])->assertRedirect('/inventario');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot->id, 'ubicacion' => 'BODEGA', 'cantidad' => 6]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot->id, 'ubicacion' => 'VITRINA', 'cantidad' => 4]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lot->id, 'tipo' => 'traspaso_salida', 'cantidad' => 4]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lot->id, 'tipo' => 'traspaso_entrada', 'cantidad' => 4]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'stock.transferred', 'actor_user_id' => $user->id]);
        $this->post('/inventario/traspasos', ['lote_id' => $lot->id, 'establecimiento_id' => $site, 'cantidad' => 2])->assertRedirect('/inventario');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot->id, 'ubicacion' => 'BODEGA', 'cantidad' => 4]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot->id, 'ubicacion' => 'VITRINA', 'cantidad' => 6]);
        $before = DB::table('movimientos_stock')->count();
        try {
            $service->traspasar($lot->id, $site, 7, $user);
            $this->fail('Se aceptó un traspaso superior al stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cantidad', $e->errors());
        }
        $expired = DB::table('lotes')->where('numero_lote', 'VENCIDO')->value('id');
        try {
            $service->traspasar($expired, $site, 1, $user);
            $this->fail('Se aceptó un lote vencido.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lote', $e->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot->id, 'ubicacion' => 'BODEGA', 'cantidad' => 4]);
        $this->assertSame($before, DB::table('movimientos_stock')->count());
        $this->post('/inventario/traspasos', ['lote_id' => $expired, 'establecimiento_id' => $site, 'cantidad' => 1])->assertSessionHasErrors('lote');
        $this->post('/inventario/traspasos', ['lote_id' => $lot->id, 'establecimiento_id' => $site, 'cantidad' => 5])->assertSessionHasErrors('cantidad');
        $this->assertSame($before, DB::table('movimientos_stock')->count());
        $this->get("/inventario?producto_id={$product}&establecimiento_id={$site}")->assertOk()->assertSee('Propuesta FEFO en bodega')->assertSee('Propuesta FEFO en vitrina')->assertDontSee('VENCIDO')->assertViewHas('totales', fn ($rows) => (int) $rows->first()->bodega === 14 && (int) $rows->first()->vitrina === 6);
        $this->get("/inventario?producto_id={$product}&establecimiento_id={$site}&estado=vencidos")->assertOk()->assertSee('VENCIDO')->assertDontSee('POSTERIOR');
        $otherSite = DB::table('establecimientos')->insertGetId(['codigo' => 'E2', 'nombre' => 'Otro centro']);
        $this->assertNull($service->proponerLote($product, $otherSite, 'BODEGA'));
        $this->assertSame('PRIMERO', $service->proponerLote($product, $site, 'VITRINA')->numero_lote);
        DB::table('existencias')->where('lote_id', $lot->id)->where('ubicacion', 'BODEGA')->update(['cantidad' => 0]);
        $this->assertSame('POSTERIOR', $service->proponerLote($product, $site, 'BODEGA')->numero_lote);
    }
}
