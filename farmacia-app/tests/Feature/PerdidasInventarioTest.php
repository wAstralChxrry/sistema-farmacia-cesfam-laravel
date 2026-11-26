<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerdidasInventarioTest extends TestCase
{
    use RefreshDatabase;

    private function preparar(bool $controlado = false): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Prueba pérdidas']);
        $categoria = DB::table('categorias')->where('nombre', 'Prueba pérdidas')->value('id');
        $this->post('/productos', ['nombre' => 'Producto pérdida', 'categoria_id' => $categoria, 'codigo_barras' => 'PERDIDA-TEST', 'stock_minimo' => 0, 'controlado' => $controlado ? '1' : '0']);
        $producto = DB::table('productos')->where('codigo_barras', 'PERDIDA-TEST')->value('id');
        $this->post('/establecimientos', ['codigo' => 'PERDIDA-TEST', 'nombre' => 'Centro pérdida']);
        $site = DB::table('establecimientos')->where('codigo', 'PERDIDA-TEST')->value('id');
        $this->post('/existencias', ['producto_id' => $producto, 'establecimiento_id' => $site, 'numero_lote' => 'PERDIDA-LOTE', 'fecha_vencimiento' => today()->addMonth()->toDateString(), 'ubicacion' => 'BODEGA', 'cantidad' => 10])->assertSessionHasNoErrors();
        $lot = DB::table('lotes')->where('producto_id', $producto)->value('id');

        return [$admin, $producto, $site, $lot];
    }

    public function test_perdida_manual_exige_disminucion_y_motivo_y_aparece_en_kardex_y_csv(): void
    {
        [$admin, , $site, $lot] = $this->preparar();
        $path = "/existencias/{$lot}/{$site}/BODEGA/corregir";
        $this->post($path, ['cantidad_anterior' => 10, 'cantidad' => 11, 'motivo' => 'Revisión', 'es_perdida' => 1])->assertSessionHasErrors('es_perdida');
        $this->post($path, ['cantidad_anterior' => 10, 'cantidad' => 9, 'motivo' => '   ', 'es_perdida' => 1])->assertSessionHasErrors('motivo');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 10]);
        $this->post($path, ['cantidad_anterior' => 10, 'cantidad' => 7, 'motivo' => 'Envase dañado', 'es_perdida' => 1])->assertSessionHasNoErrors();
        $movement = DB::table('movimientos_stock')->where('tipo', 'perdida_salida')->first();
        $this->assertSame(3, (int) $movement->cantidad);
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $admin->id, 'event_key' => 'stock.corrected', 'entidad_id' => $movement->id]);
        $this->get('/auditoria')->assertOk()->assertSee('Pérdida')->assertSee('Envase dañado');
        $this->get($path)->assertOk()->assertSee('Pérdida')->assertSee('Envase dañado');
        $this->get('/reportes/kardex?sentido=perdida')->assertOk()->assertSee('Pérdida')->assertSee('Envase dañado')->assertDontSee('registro inicial');
        $csv = $this->get('/reportes/kardex/exportar?sentido=perdida')->assertOk()->streamedContent();
        $this->assertStringContainsString('perdida_salida', $csv);
        $this->assertStringContainsString('Envase dañado', $csv);
        $history = $this->get('/reportes/kardex?vista=historico')->assertOk();
        $history->assertViewHas('resultados', fn ($rows) => (int) $rows->firstWhere('numero_lote', 'PERDIDA-LOTE')->saldo === 7);
        $history->assertViewHas('descuadres', false);
        $historicalCsv = $this->get('/reportes/kardex/exportar?vista=historico')->assertOk()->streamedContent();
        $this->assertStringContainsString('PERDIDA-LOTE', $historicalCsv);
        $this->assertStringNotContainsString('Hay diferencias; revisar historial', $historicalCsv);
    }

    public function test_conteo_por_perdida_guarda_clasificacion_motivo_y_previene_cambios_desactualizados(): void
    {
        [, $producto, $site, $lot] = $this->preparar();
        $this->post('/inventario-fisico', ['producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA'])->assertSessionHasNoErrors();
        $id = DB::table('inventarios_fisicos')->latest('id')->value('id');
        $line = DB::table('inventario_fisico_detalles')->where('inventario_fisico_id', $id)->first();
        $this->put("/inventario-fisico/{$id}", ['revision' => 0, 'lineas' => [['id' => $line->id, 'cantidad' => 11, 'motivo' => 'No es pérdida', 'es_perdida' => 1]]])->assertSessionHasErrors('lineas');
        $this->put("/inventario-fisico/{$id}", ['revision' => 0, 'lineas' => [['id' => $line->id, 'cantidad' => 6, 'motivo' => 'Unidades rotas', 'es_perdida' => 1]]])->assertSessionHasNoErrors();
        $this->get("/inventario-fisico/{$id}/revisar")->assertSee('Pérdida')->assertSee('Unidades rotas');
        $this->post("/inventario-fisico/{$id}/confirmar", ['revision' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventario_fisico_detalles', ['id' => $line->id, 'es_perdida' => true, 'resultado' => 'AJUSTADO']);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lot, 'tipo' => 'perdida_salida', 'cantidad' => 4, 'referencia_id' => $line->id]);
        $this->get('/reportes/kardex?sentido=perdida')->assertSee('Unidades rotas');
        $this->post("/inventario-fisico/{$id}/confirmar", ['revision' => 1])->assertSessionHasErrors('revision');
        $this->assertSame(1, DB::table('movimientos_stock')->where('tipo', 'perdida_salida')->count());
    }

    public function test_controlado_no_se_ajusta_automaticamente(): void
    {
        [, $producto, $site, $lot] = $this->preparar(true);
        $this->post("/existencias/{$lot}/{$site}/BODEGA/corregir", ['cantidad_anterior' => 10, 'cantidad' => 8, 'motivo' => 'Controlado', 'es_perdida' => 1])->assertSessionHasErrors('cantidad');
        $this->post('/inventario-fisico', ['producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA'])->assertSessionHasNoErrors();
        $id = DB::table('inventarios_fisicos')->latest('id')->value('id');
        $line = DB::table('inventario_fisico_detalles')->where('inventario_fisico_id', $id)->first();
        $this->put("/inventario-fisico/{$id}", ['revision' => 0, 'lineas' => [['id' => $line->id, 'cantidad' => 8, 'motivo' => 'Revisar faltante', 'es_perdida' => 1]]])->assertSessionHasNoErrors();
        $this->post("/inventario-fisico/{$id}/confirmar", ['revision' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventario_fisico_detalles', ['id' => $line->id, 'es_perdida' => true, 'resultado' => 'REQUIERE_REVISION']);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 10]);
        $this->assertDatabaseMissing('movimientos_stock', ['tipo' => 'perdida_salida', 'lote_id' => $lot]);
    }

    public function test_reversion_rechaza_perder_clasificacion_de_controlados_pendientes(): void
    {
        [, $producto, $site] = $this->preparar(true);
        $this->post('/inventario-fisico', ['producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA'])->assertSessionHasNoErrors();
        $id = DB::table('inventarios_fisicos')->latest('id')->value('id');
        $line = DB::table('inventario_fisico_detalles')->where('inventario_fisico_id', $id)->first();
        $this->put("/inventario-fisico/{$id}", ['revision' => 0, 'lineas' => [['id' => $line->id, 'cantidad' => 8, 'motivo' => 'Revisar faltante', 'es_perdida' => 1]]])->assertSessionHasNoErrors();
        $this->post("/inventario-fisico/{$id}/confirmar", ['revision' => 1])->assertSessionHasNoErrors();
        $migration = require database_path('migrations/2026_11_26_000001_add_perdida_to_inventario_fisico_detalles.php');
        try {
            $migration->down();
            $this->fail('La reversión no debe borrar clasificaciones existentes.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('pérdidas registradas', $exception->getMessage());
        }
        $this->assertDatabaseHas('inventario_fisico_detalles', ['id' => $line->id, 'es_perdida' => true, 'resultado' => 'REQUIERE_REVISION']);
    }

    public function test_correccion_previa_no_se_reclasifica_y_toma_desactualizada_no_aplica_perdida(): void
    {
        [$admin, $producto, $site, $lot] = $this->preparar();
        $this->post('/inventario-fisico', ['producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA'])->assertSessionHasNoErrors();
        $id = DB::table('inventarios_fisicos')->latest('id')->value('id');
        $line = DB::table('inventario_fisico_detalles')->where('inventario_fisico_id', $id)->first();
        $this->put("/inventario-fisico/{$id}", ['revision' => 0, 'lineas' => [['id' => $line->id, 'cantidad' => 6, 'motivo' => 'Conteo', 'es_perdida' => 1]]])->assertSessionHasNoErrors();
        $this->post("/existencias/{$lot}/{$site}/BODEGA/corregir", ['cantidad_anterior' => 10, 'cantidad' => 9, 'motivo' => 'Corrección anterior'])->assertSessionHasNoErrors();
        $this->post("/inventario-fisico/{$id}/confirmar", ['revision' => 1])->assertSessionHasErrors('lineas');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 9]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lot, 'tipo' => 'correccion_salida', 'cantidad' => 1, 'user_id' => $admin->id]);
        $this->assertDatabaseMissing('movimientos_stock', ['lote_id' => $lot, 'tipo' => 'perdida_salida']);
        $this->get('/reportes/kardex?sentido=perdida')->assertDontSee('Corrección anterior');
        $this->get('/reportes/kardex')->assertSee('Corrección anterior');
    }

    public function test_movimiento_a_carro_se_refleja_como_salida_en_historial_y_conciliacion(): void
    {
        [$admin, , $site, $lot] = $this->preparar();
        DB::table('existencias')->where('lote_id', $lot)->where('establecimiento_id', $site)->where('ubicacion', 'BODEGA')->update(['cantidad' => 8]);
        DB::table('movimientos_stock')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'user_id' => $admin->id, 'tipo' => 'carro_salida', 'cantidad' => 2, 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/reportes/kardex?sentido=salida')->assertSee('carro salida');
        $this->get('/reportes/kardex?vista=historico')->assertViewHas('descuadres', false)
            ->assertViewHas('resultados', fn ($rows) => (int) $rows->firstWhere('numero_lote', 'PERDIDA-LOTE')->saldo === 8);
    }

    public function test_exportacion_neutraliza_justificaciones_que_parecen_formulas(): void
    {
        [, , $site, $lot] = $this->preparar();
        $this->post("/existencias/{$lot}/{$site}/BODEGA/corregir", ['cantidad_anterior' => 10, 'cantidad' => 9, 'motivo' => '=1+1', 'es_perdida' => 1])->assertSessionHasNoErrors();
        $csv = $this->get('/reportes/kardex/exportar?sentido=perdida')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
    }
}
