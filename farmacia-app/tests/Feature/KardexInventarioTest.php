<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KardexInventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_exportacion_historica_vacia_informa_descuadre_global(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $category = DB::table('categorias')->value('id');
        $product = DB::table('productos')->insertGetId(['nombre' => 'Producto', 'categoria_id' => $category, 'codigo_barras' => 'SIN-MOV', 'stock_minimo' => 0]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'SIN-MOV', 'nombre' => 'Centro']);
        $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'SIN-MOV', 'fecha_vencimiento' => today()->addYear()->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 3]);

        $csv = $this->actingAs($admin)->get('/reportes/kardex/exportar?vista=historico')->assertOk()->streamedContent();
        $this->assertStringContainsString('Sin registros para los filtros', $csv);
        $this->assertStringContainsString('Hay diferencias; revisar historial', $csv);
    }

    public function test_lotes_vencidos_y_productos_inactivos_no_cuentan_como_disponibles(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20)->startOfDay());
        $user = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($user)->post('/categorias', ['nombre' => 'Prueba']);
        $category = DB::table('categorias')->value('id');
        $this->post('/productos', ['nombre' => 'Producto', 'categoria_id' => $category, 'codigo_barras' => '789', 'stock_minimo' => 0]);
        $product = DB::table('productos')->value('id');
        $this->post('/establecimientos', ['codigo' => 'E3', 'nombre' => 'Centro']);
        $site = DB::table('establecimientos')->value('id');
        foreach ([['VENCIDO-K', '2026-11-19', 5], ['VIGENTE-K', '2026-11-20', 3]] as [$numero, $fecha, $cantidad]) {
            $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => $numero, 'fecha_vencimiento' => $fecha, 'ubicacion' => 'BODEGA', 'cantidad' => $cantidad]);
        }
        $this->get('/existencias')->assertOk()->assertViewHas('categories', fn ($rows) => (int) $rows->firstWhere('id', $category)->bodega === 3)->assertDontSee('VENCIDO-K');
        $this->get('/inventario?estado=vencidos')->assertOk()->assertSee('VENCIDO-K')->assertDontSee('VIGENTE-K');

        DB::table('productos')->where('id', $product)->update(['activo' => false]);
        $this->get('/existencias')->assertOk()->assertViewHas('categories', fn ($rows) => (int) $rows->firstWhere('id', $category)->bodega === 0);
        $lot = DB::table('lotes')->where('numero_lote', 'VIGENTE-K')->value('id');
        $this->post('/inventario/traspasos', ['lote_id' => $lot, 'establecimiento_id' => $site, 'cantidad' => 1])->assertSessionHasErrors('lote');
        $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => 'NUEVO', 'fecha_vencimiento' => '2027-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 1])->assertSessionHasErrors('producto_id');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 3]);
    }

    public function test_kardex_muestra_movimientos_y_saldo_historico_por_lote_y_ubicacion(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20)->startOfDay());
        $user = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($user)->post('/categorias', ['nombre' => 'Prueba']);
        $category = DB::table('categorias')->value('id');
        $this->post('/productos', ['nombre' => 'Producto Kardex', 'categoria_id' => $category, 'codigo_barras' => '123', 'stock_minimo' => 0]);
        $product = DB::table('productos')->value('id');
        $this->post('/establecimientos', ['codigo' => 'E1', 'nombre' => 'Centro Kardex']);
        $site = DB::table('establecimientos')->value('id');
        $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => 'LOTE-K', 'fecha_vencimiento' => '2027-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 10]);
        $lot = DB::table('lotes')->value('id');
        $this->post('/inventario/traspasos', ['lote_id' => $lot, 'establecimiento_id' => $site, 'cantidad' => 4]);

        $this->get('/reportes/kardex?sentido=salida&lote=LOTE-K')->assertOk()
            ->assertSee('traspaso salida')->assertDontSee('registro inicial')->assertSee('LOTE-K');
        $this->get('/reportes/kardex?vista=historico&corte=2026-11-20')->assertOk()
            ->assertViewHas('resultados', function ($rows): bool {
                return $rows->count() === 2
                    && (int) $rows->firstWhere('ubicacion', 'BODEGA')->saldo === 6
                    && (int) $rows->firstWhere('ubicacion', 'VITRINA')->saldo === 4;
            });
        $this->get('/reportes/kardex?vista=historico&corte=2026-11-19')->assertOk()
            ->assertSee('No hay registros para los filtros seleccionados.');
        $this->get('/reportes/kardex/exportar?lote=LOTE-K')->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs(User::factory()->create(['role' => UserRole::Vendedor]))->get('/reportes/kardex')->assertForbidden();
        $this->get('/reportes/kardex/exportar')->assertForbidden();

        DB::table('existencias')->where('lote_id', $lot)->where('ubicacion', 'BODEGA')->update(['cantidad' => 9]);
        $this->actingAs($user)->get('/reportes/kardex?vista=historico')->assertOk()->assertSee('Se detectaron diferencias entre el stock actual y los movimientos registrados.');
    }

    public function test_avisa_si_el_historial_contiene_un_tipo_de_movimiento_desconocido(): void
    {
        $user = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($user)->post('/categorias', ['nombre' => 'Prueba']);
        $category = DB::table('categorias')->value('id');
        $this->post('/productos', ['nombre' => 'Producto', 'categoria_id' => $category, 'codigo_barras' => '456', 'stock_minimo' => 0]);
        $product = DB::table('productos')->value('id');
        $this->post('/establecimientos', ['codigo' => 'E2', 'nombre' => 'Centro']);
        $site = DB::table('establecimientos')->value('id');
        $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => 'L', 'fecha_vencimiento' => '2028-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 3]);
        $lot = DB::table('lotes')->value('id');
        DB::table('movimientos_stock')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'user_id' => $user->id, 'ubicacion' => 'BODEGA', 'tipo' => 'tipo_desconocido', 'cantidad' => 2, 'created_at' => now(), 'updated_at' => now()]);

        $this->get('/reportes/kardex?vista=historico')->assertOk()->assertSee('Revisar: movimientos desconocidos');
    }
}
