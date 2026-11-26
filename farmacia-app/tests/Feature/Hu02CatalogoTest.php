<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Hu02CatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_familias_iniciales_son_idempotentes_y_conservan_categorias_existentes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Categoría existente']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto existente', 'categoria_id' => $categoria, 'codigo_barras' => 'PREEXISTENTE', 'stock_minimo' => 0]);
        $migracion = require database_path('migrations/2026_11_21_000001_add_familias_iniciales.php');
        $migracion->up();
        $migracion->up();

        foreach (['Medicamentos', 'Dispositivos médicos', 'Insumos dentales'] as $familia) {
            $this->assertSame(1, DB::table('categorias')->where('nombre', $familia)->count());
        }
        $this->assertDatabaseHas('productos', ['id' => $producto, 'categoria_id' => $categoria]);
        $this->actingAs($admin)->get('/productos/nuevo')->assertOk()
            ->assertSeeInOrder(['Familias principales', 'Dispositivos médicos', 'Insumos dentales', 'Medicamentos', 'Otras categorías existentes', 'Categoría existente'])
            ->assertSee('Precio inicial de compra referencial');
        $this->get("/productos/{$producto}/editar")->assertOk()
            ->assertSee('value="'.$categoria.'" selected', false)
            ->assertSeeInOrder(['Familias principales', 'Medicamentos', 'Otras categorías existentes', 'Categoría existente']);
        $this->put("/productos/{$producto}", ['nombre' => 'Producto existente', 'categoria_id' => $categoria, 'codigo_barras' => 'PREEXISTENTE', 'stock_minimo' => 0])->assertRedirect('/productos');
        $this->assertDatabaseHas('productos', ['id' => $producto, 'categoria_id' => $categoria]);
    }

    public function test_producto_genera_sku_y_valida_sku_y_precio(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Productos de prueba']);
        $categoria = DB::table('categorias')->where('nombre', 'Productos de prueba')->value('id');
        $data = ['nombre' => 'Producto uno', 'categoria_id' => $categoria, 'codigo_barras' => 'BARRA-1', 'stock_minimo' => 0, 'precio_inicial' => '125.50'];
        $this->post('/productos', $data)->assertRedirect('/productos');
        $producto = DB::table('productos')->where('codigo_barras', 'BARRA-1')->first();
        $this->assertNotEmpty($producto->sku);
        $this->assertEquals(125.50, $producto->precio_inicial);
        $this->post('/productos', [...$data, 'codigo_barras' => 'BARRA-2', 'sku' => $producto->sku])->assertSessionHasErrors('sku');
        $this->post('/productos', [...$data, 'codigo_barras' => 'BARRA-2', 'precio_inicial' => '-1'])->assertSessionHasErrors('precio_inicial');
        $this->put("/productos/{$producto->id}", $data)->assertRedirect('/productos');
        $this->assertSame($producto->sku, DB::table('productos')->where('id', $producto->id)->value('sku'));
    }

    public function test_desactivar_y_reactivar_conserva_producto_stock_e_historial_y_exige_administrador(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Familia de prueba']);
        $categoria = DB::table('categorias')->where('nombre', 'Familia de prueba')->value('id');
        $this->post('/productos', ['nombre' => 'Medicamento', 'categoria_id' => $categoria, 'codigo_barras' => 'ABC', 'stock_minimo' => 0]);
        $producto = DB::table('productos')->where('codigo_barras', 'ABC')->value('id');
        $this->post('/establecimientos', ['codigo' => 'CES', 'nombre' => 'Centro']);
        $centro = DB::table('establecimientos')->where('codigo', 'CES')->value('id');
        $this->post('/existencias', ['producto_id' => $producto, 'establecimiento_id' => $centro, 'numero_lote' => 'L1', 'fecha_vencimiento' => '2030-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 5]);
        $this->patch("/productos/{$producto}/estado", ['activo' => 0])->assertRedirect('/productos');
        $this->assertDatabaseHas('productos', ['id' => $producto, 'activo' => false]);
        $this->assertDatabaseHas('existencias', ['establecimiento_id' => $centro, 'cantidad' => 5]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'product.deactivated', 'entidad_id' => $producto]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Vendedor]))->patch("/productos/{$producto}/estado", ['activo' => 1])->assertForbidden();
        $this->actingAs($admin)->patch("/productos/{$producto}/estado", ['activo' => 1])->assertRedirect('/productos');
        $this->assertDatabaseHas('productos', ['id' => $producto, 'activo' => true]);
    }

    public function test_categoria_vacia_requiere_dos_confirmaciones_y_registra_eliminacion(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría temporal']);
        $id = DB::table('categorias')->where('nombre', 'Categoría temporal')->value('id');
        $this->delete("/categorias/{$id}")->assertSessionHasErrors('category_delete');
        $this->assertDatabaseHas('categorias', ['id' => $id]);
        $this->get("/categorias/{$id}/eliminar")->assertOk()->assertSee('Confirmación 1 de 2');
        $this->post("/categorias/{$id}/eliminar/confirmar")->assertOk()->assertSee('Confirmación 2 de 2');
        $this->assertDatabaseHas('categorias', ['id' => $id]);
        $this->delete("/categorias/{$id}")->assertRedirect('/productos');
        $this->assertDatabaseMissing('categorias', ['id' => $id]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'category.deleted', 'actor_user_id' => $admin->id, 'entidad' => 'categorias', 'entidad_id' => $id]);
    }

    public function test_no_se_elimina_categoria_si_se_asocia_un_producto_durante_la_confirmacion(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría protegida']);
        $id = DB::table('categorias')->where('nombre', 'Categoría protegida')->value('id');
        $this->post("/categorias/{$id}/eliminar/confirmar")->assertOk();
        $this->post('/productos', ['nombre' => 'Producto ficticio', 'categoria_id' => $id, 'codigo_barras' => '000099', 'stock_minimo' => 0]);
        $this->delete("/categorias/{$id}")->assertSessionHasErrors('category_delete');
        $this->assertDatabaseHas('categorias', ['id' => $id]);
        $this->assertDatabaseHas('productos', ['categoria_id' => $id, 'codigo_barras' => '000099']);
        $this->get("/categorias/{$id}/eliminar")->assertOk()->assertSee('producto asociado')->assertDontSee('Sí, continuar');
        $this->post("/categorias/{$id}/eliminar/confirmar")->assertSessionHasErrors('category_delete');
    }

    public function test_vendedor_no_puede_eliminar_categorias(): void
    {
        $user = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($user)->delete('/categorias/1')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'authorization.denied', 'actor_user_id' => $user->id]);
    }

    public function test_el_catalogo_rechaza_los_tres_roles_no_administradores(): void
    {
        foreach ([UserRole::Vendedor, UserRole::TecnicoFarmacia, UserRole::QuimicoFarmaceutico] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/productos')->assertForbidden();
            $this->post('/productos', [])->assertForbidden();
            $this->get('/existencias')->assertForbidden();
            $this->post('/existencias', [])->assertForbidden();
            $this->assertDatabaseHas('audit_events', ['actor_user_id' => $user->id, 'event_key' => 'authorization.denied']);
        }
    }

    public function test_total_de_categoria_suma_productos_lotes_y_establecimientos_sin_duplicar(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría A']);
        $this->post('/categorias', ['nombre' => 'Categoría B']);
        $a = DB::table('categorias')->where('nombre', 'Categoría A')->value('id');
        $b = DB::table('categorias')->where('nombre', 'Categoría B')->value('id');
        $this->post('/productos', ['nombre' => 'Producto A1', 'categoria_id' => $a, 'codigo_barras' => 'A1', 'stock_minimo' => 0]);
        $this->post('/productos', ['nombre' => 'Producto A2', 'categoria_id' => $a, 'codigo_barras' => 'A2', 'stock_minimo' => 0]);
        $this->post('/productos', ['nombre' => 'Producto B', 'categoria_id' => $b, 'codigo_barras' => 'B1', 'stock_minimo' => 0]);
        $this->post('/establecimientos', ['codigo' => 'E1', 'nombre' => 'Centro 1']);
        $this->post('/establecimientos', ['codigo' => 'E2', 'nombre' => 'Centro 2']);
        $e1 = DB::table('establecimientos')->where('codigo', 'E1')->value('id');
        $e2 = DB::table('establecimientos')->where('codigo', 'E2')->value('id');
        foreach ([['A1', 'L1', $e1, 'BODEGA', 10], ['A1', 'L1', $e1, 'VITRINA', 3], ['A1', 'L2', $e2, 'BODEGA', 5], ['A2', 'L1', $e1, 'VITRINA', 7], ['B1', 'L1', $e1, 'BODEGA', 99]] as [$code, $lot, $site, $location, $quantity]) {
            $this->post('/existencias', ['producto_id' => DB::table('productos')->where('codigo_barras', $code)->value('id'), 'establecimiento_id' => $site, 'numero_lote' => $lot, 'fecha_vencimiento' => '2030-01-01', 'ubicacion' => $location, 'cantidad' => $quantity])->assertRedirect('/existencias');
        }
        $this->get('/existencias')->assertOk()->assertViewHas('categories', function ($categories): bool {
            $a = $categories->firstWhere('nombre', 'Categoría A');
            $b = $categories->firstWhere('nombre', 'Categoría B');

            return (int) $a->bodega === 15 && (int) $a->vitrina === 10 && (int) $b->bodega === 99 && (int) $b->vitrina === 0;
        });
        $this->assertDatabaseCount('movimientos_stock', 5);
    }

    public function test_stock_minimo_acepta_enteros_sin_ceros_iniciales(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría ficticia']);
        $category = DB::table('categorias')->where('nombre', 'Categoría ficticia')->value('id');
        $data = ['nombre' => 'Producto ficticio', 'categoria_id' => $category, 'codigo_barras' => '00009'];
        $this->post('/productos', [...$data, 'stock_minimo' => '01'])->assertSessionHasErrors('stock_minimo');
        $this->assertDatabaseMissing('productos', ['codigo_barras' => '00009']);
        $this->post('/productos', [...$data, 'stock_minimo' => '1'])->assertRedirect('/productos');
        $product = DB::table('productos')->where('codigo_barras', '00009')->first();
        $this->put("/productos/{$product->id}", [...$data, 'stock_minimo' => '0'])->assertRedirect('/productos');
        $this->assertDatabaseHas('productos', ['id' => $product->id, 'stock_minimo' => 0]);
    }

    public function test_forma_y_concentracion_se_guardan_y_editan_sin_imponer_unidades(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría ficticia']);
        $category = DB::table('categorias')->where('nombre', 'Categoría ficticia')->value('id');
        $data = ['nombre' => 'Producto ficticio', 'categoria_id' => $category, 'codigo_barras' => '00001', 'stock_minimo' => 0, 'forma_farmaceutica' => 'Comprimido', 'concentracion' => '500 mg'];
        $this->post('/productos', $data)->assertRedirect('/productos');
        $product = DB::table('productos')->where('codigo_barras', '00001')->first();
        $this->assertSame('Comprimido', $product->forma_farmaceutica);
        $this->assertSame('500 mg', $product->concentracion);
        $this->put("/productos/{$product->id}", [...$data, 'forma_farmaceutica' => 'Suspensión oral', 'concentracion' => '125 mg/5 mL'])->assertRedirect('/productos');
        $this->get('/productos')->assertOk()->assertSee('Suspensión oral')->assertSee('125 mg/5 mL');
        $this->get('/existencias')->assertOk()->assertSee('Suspensión oral')->assertSee('125 mg/5 mL');
        $this->get("/productos/{$product->id}/editar")->assertOk()->assertSee('125 mg/5 mL')->assertSee('Suspensión oral');
        $this->put("/productos/{$product->id}", [...$data, 'forma_farmaceutica' => str_repeat('a', 101)])->assertSessionHasErrors('forma_farmaceutica');
    }

    public function test_administrador_crea_categoria_y_producto_y_se_rechaza_codigo_duplicado(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría de prueba'])->assertRedirect('/productos');
        $category = DB::table('categorias')->where('nombre', 'Categoría de prueba')->value('id');
        $data = ['nombre' => 'Producto ficticio', 'categoria_id' => $category, 'codigo_barras' => '1234567890', 'stock_minimo' => 5];
        $this->post('/productos', $data)->assertRedirect('/productos');
        $this->post('/productos', $data)->assertSessionHasErrors(['codigo_barras' => 'El valor indicado para código de barras ya está registrado.']);
        $this->post('/productos', ['stock_minimo' => 0])->assertSessionHasErrors(['nombre', 'categoria_id', 'codigo_barras']);
        $this->get('/productos')->assertOk()->assertSee('Producto ficticio')->assertSee('Categoría de prueba');
        $this->assertDatabaseCount('productos', 1);
        $this->get('/productos/invalido/editar')->assertNotFound();
        $this->get('/productos?q[]=x')->assertSessionHasErrors('q');
        $this->put("/categorias/{$category}", ['nombre' => 'Categoría actualizada'])->assertRedirect('/productos');
        $this->get('/productos')->assertOk()->assertSee('Categoría actualizada');
        $this->assertDatabaseHas('audit_events', ['event_key' => 'category.updated']);
    }

    public function test_otros_roles_no_pueden_acceder_al_catalogo_y_el_intento_se_audita(): void
    {
        $user = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($user)->get('/productos')->assertForbidden();
        $this->get('/existencias')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $user->id, 'event_key' => 'authorization.denied']);
    }

    public function test_stock_por_lote_separa_ubicaciones_y_registra_movimientos(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Prueba']);
        $category = DB::table('categorias')->where('nombre', 'Prueba')->value('id');
        $this->post('/productos', ['nombre' => 'Producto', 'categoria_id' => $category, 'codigo_barras' => '00012', 'stock_minimo' => 0]);
        $product = DB::table('productos')->where('codigo_barras', '00012')->value('id');
        $this->post('/establecimientos', ['nombre' => 'Centro ficticio', 'codigo' => 'CENTRO-1'])->assertRedirect('/existencias');
        $site = DB::table('establecimientos')->where('codigo', 'CENTRO-1')->value('id');
        $data = ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => 'LOTE-1', 'fecha_vencimiento' => '2030-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 12];
        $this->post('/existencias', $data)->assertRedirect('/existencias');
        $this->post('/existencias', [...$data, 'ubicacion' => 'VITRINA', 'cantidad' => 3])->assertRedirect('/existencias');
        $this->post('/existencias', $data)->assertSessionHasErrors('ubicacion');
        $this->post('/existencias', [...$data, 'fecha_vencimiento' => '2031-01-01'])->assertSessionHasErrors('fecha_vencimiento');
        $this->post('/existencias', [...$data, 'numero_lote' => 'LOTE-2', 'cantidad' => -1])->assertSessionHasErrors('cantidad');
        $this->assertDatabaseHas('existencias', ['establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 12]);
        $this->assertDatabaseHas('existencias', ['establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 3]);
        $this->assertDatabaseCount('movimientos_stock', 2);
        $movement = DB::table('movimientos_stock')->where('ubicacion', 'BODEGA')->first();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'stock.initial_registered', 'entidad' => 'movimientos_stock', 'entidad_id' => $movement->id]);
        $this->assertNull($movement->referencia_tipo);
        $this->assertNull($movement->referencia_id);
        $this->get('/existencias')->assertOk()->assertViewHas('categories', function ($categories): bool {
            $category = $categories->firstWhere('nombre', 'Prueba');

            return $category !== null && (int) $category->bodega === 12 && (int) $category->vitrina === 3;
        });
    }

    public function test_corregir_stock_registra_motivo_movimiento_y_rechaza_valores_desactualizados(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría ficticia']);
        $category = DB::table('categorias')->where('nombre', 'Categoría ficticia')->value('id');
        $this->post('/productos', ['nombre' => 'Producto ficticio', 'categoria_id' => $category, 'codigo_barras' => '123', 'stock_minimo' => 0]);
        $product = DB::table('productos')->where('codigo_barras', '123')->value('id');
        $this->post('/establecimientos', ['codigo' => 'CES-1', 'nombre' => 'Centro ficticio']);
        $site = DB::table('establecimientos')->where('codigo', 'CES-1')->value('id');
        $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => 'L-1', 'fecha_vencimiento' => '2030-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 10]);
        $lot = DB::table('lotes')->where('producto_id', $product)->value('id');
        $url = "/existencias/{$lot}/{$site}/BODEGA/corregir";
        $this->get($url)->assertOk()->assertSee('Cantidad actual:');
        $this->post($url, ['cantidad_anterior' => 10, 'cantidad' => 7, 'motivo' => 'Error de digitación'])->assertRedirect('/existencias');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 7]);
        $movement = DB::table('movimientos_stock')->where('tipo', 'correccion_salida')->first();
        $this->assertNotNull($movement);
        $this->assertSame(3, (int) $movement->cantidad);
        $audit = DB::table('audit_events')->where('event_key', 'stock.corrected')->where('entidad_id', $movement->id)->first();
        $this->assertSame('Error de digitación', json_decode($audit->details, true)['motivo']);
        $this->get($url)->assertOk()->assertSee('Error de digitación')->assertSee('Corrección: disminución');
        $this->post($url, ['cantidad_anterior' => 10, 'cantidad' => 5, 'motivo' => 'Formulario antiguo'])->assertSessionHasErrors('cantidad');
        $this->post($url, ['cantidad_anterior' => 7, 'cantidad' => 8, 'motivo' => ''])->assertSessionHasErrors('motivo');
        $this->post($url, ['cantidad_anterior' => 7, 'cantidad' => '01', 'motivo' => 'Inválido'])->assertSessionHasErrors('cantidad');
        $this->assertDatabaseCount('movimientos_stock', 2);
        $this->post($url, ['cantidad_anterior' => 7, 'cantidad' => 9, 'motivo' => 'Segunda corrección'])->assertRedirect('/existencias');
        $this->assertDatabaseHas('movimientos_stock', ['tipo' => 'correccion_entrada', 'cantidad' => 2]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 9]);
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($seller)->post($url, ['cantidad_anterior' => 9, 'cantidad' => 1, 'motivo' => 'No autorizado'])->assertForbidden();
    }

    public function test_no_permite_corregir_controlados_ni_cambiar_su_clasificacion_con_lotes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Categoría ficticia']);
        $category = DB::table('categorias')->where('nombre', 'Categoría ficticia')->value('id');
        $productData = ['nombre' => 'Producto controlado ficticio', 'categoria_id' => $category, 'codigo_barras' => '555', 'stock_minimo' => 0, 'controlado' => 1];
        $this->post('/productos', $productData);
        $product = DB::table('productos')->where('codigo_barras', '555')->value('id');
        $this->post('/establecimientos', ['codigo' => 'C-1', 'nombre' => 'Centro ficticio']);
        $site = DB::table('establecimientos')->where('codigo', 'C-1')->value('id');
        $this->post('/existencias', ['producto_id' => $product, 'establecimiento_id' => $site, 'numero_lote' => 'L-1', 'fecha_vencimiento' => '2030-01-01', 'ubicacion' => 'BODEGA', 'cantidad' => 10]);
        $lot = DB::table('lotes')->where('producto_id', $product)->value('id');
        $url = "/existencias/{$lot}/{$site}/BODEGA/corregir";
        $this->get($url)->assertOk()->assertSee('requiere el flujo de autorización')->assertDontSee('Guardar corrección');
        $this->post($url, ['cantidad_anterior' => 10, 'cantidad' => 1, 'motivo' => 'Prueba'])->assertSessionHasErrors('cantidad');
        $this->put("/productos/{$product}", [...$productData, 'controlado' => 0])->assertSessionHasErrors('controlado');
        $this->assertDatabaseHas('productos', ['id' => $product, 'controlado' => true]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 10]);
        $this->assertDatabaseCount('movimientos_stock', 1);
    }
}
