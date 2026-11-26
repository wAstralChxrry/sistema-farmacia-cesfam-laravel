<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventarioFisicoTest extends TestCase
{
    use RefreshDatabase;

    private function preparar(bool $controlado = false): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->post('/categorias', ['nombre' => 'Conteo físico']);
        $categoria = DB::table('categorias')->where('nombre', 'Conteo físico')->value('id');
        $this->post('/productos', ['nombre' => 'Producto inventario físico', 'categoria_id' => $categoria, 'codigo_barras' => 'INV-FISICO', 'stock_minimo' => 0, 'controlado' => $controlado ? '1' : '0']);
        $producto = DB::table('productos')->where('codigo_barras', 'INV-FISICO')->value('id');
        $this->post('/establecimientos', ['codigo' => 'INV-FISICO', 'nombre' => 'Centro de conteo']);
        $site = DB::table('establecimientos')->where('codigo', 'INV-FISICO')->value('id');
        foreach ([['LOTE-A', today()->addDays(30)->toDateString(), 10], ['LOTE-V', today()->subDay()->toDateString(), 4]] as [$numero, $fecha, $cantidad]) {
            $this->post('/existencias', ['producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'numero_lote' => $numero, 'fecha_vencimiento' => $fecha, 'cantidad' => $cantidad])->assertSessionHasNoErrors();
        }
        $this->post('/inventario-fisico', ['producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA'])->assertSessionHasNoErrors();
        $session = DB::table('inventarios_fisicos')->latest('id')->first();
        $details = DB::table('inventario_fisico_detalles as d')->join('lotes as l', 'l.id', '=', 'd.lote_id')->where('d.inventario_fisico_id', $session->id)->select('d.*', 'l.numero_lote')->get()->keyBy('numero_lote');

        return [$admin, $site, $session, $details];
    }

    public function test_cuenta_ajusta_con_movimiento_y_no_modifica_lotes_no_contados(): void
    {
        [$admin, $site, $session, $details] = $this->preparar();
        $this->put('/inventario-fisico/'.$session->id, ['revision' => 0, 'lineas' => [
            ['id' => $details['LOTE-A']->id, 'cantidad' => 7, 'motivo' => 'Diferencia de conteo'],
            ['id' => $details['LOTE-V']->id, 'cantidad' => null, 'motivo' => null],
        ]])->assertSessionHasNoErrors();
        $this->get('/inventario-fisico/'.$session->id)->assertOk()->assertSee('Revisar conteo guardado')->assertDontSee('Confirmar toma</button>', false);
        $this->get('/inventario-fisico/'.$session->id.'/revisar')->assertOk()->assertSee('Revisión de los valores guardados')->assertSee('Diferencia guardada')->assertSee('-3');
        $this->post('/inventario-fisico/'.$session->id.'/confirmar', ['revision' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('existencias', ['lote_id' => $details['LOTE-A']->lote_id, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 7]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $details['LOTE-V']->lote_id, 'cantidad' => 4]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $details['LOTE-A']->lote_id, 'tipo' => 'correccion_salida', 'cantidad' => 3, 'referencia_tipo' => 'inventario_fisico_detalle', 'referencia_id' => $details['LOTE-A']->id]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'inventario_fisico.confirmed', 'actor_user_id' => $admin->id, 'entidad_id' => $session->id]);
        $this->post('/inventario-fisico/'.$session->id.'/confirmar', ['revision' => 1])->assertSessionHasErrors('revision');
        $this->assertSame(1, DB::table('movimientos_stock')->where('referencia_tipo', 'inventario_fisico_detalle')->count());
    }

    public function test_controlados_se_cuentan_pero_no_se_ajustan_automaticamente(): void
    {
        [, , $session, $details] = $this->preparar(true);
        $this->put('/inventario-fisico/'.$session->id, ['revision' => 0, 'lineas' => [['id' => $details['LOTE-A']->id, 'cantidad' => 5, 'motivo' => 'Diferencia observada']]])->assertSessionHasNoErrors();
        $this->post('/inventario-fisico/'.$session->id.'/confirmar', ['revision' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventario_fisico_detalles', ['id' => $details['LOTE-A']->id, 'cantidad_contada' => 5, 'resultado' => 'REQUIERE_REVISION']);
        $this->assertDatabaseHas('existencias', ['lote_id' => $details['LOTE-A']->lote_id, 'cantidad' => 10]);
        $this->assertDatabaseMissing('movimientos_stock', ['referencia_tipo' => 'inventario_fisico_detalle', 'referencia_id' => $details['LOTE-A']->id]);
    }

    public function test_rechaza_version_aba_sin_aplicar_ningun_ajuste(): void
    {
        [, $site, $session, $details] = $this->preparar();
        $linea = $details['LOTE-A'];
        $this->put('/inventario-fisico/'.$session->id, ['revision' => 0, 'lineas' => [['id' => $linea->id, 'cantidad' => 8, 'motivo' => 'Conteo']]])->assertSessionHasNoErrors();
        $path = '/existencias/'.$linea->lote_id.'/'.$site.'/BODEGA/corregir';
        $this->post($path, ['cantidad_anterior' => 10, 'cantidad' => 9, 'motivo' => 'Cambio 1'])->assertSessionHasNoErrors();
        $this->post($path, ['cantidad_anterior' => 9, 'cantidad' => 10, 'motivo' => 'Cambio 2'])->assertSessionHasNoErrors();
        $this->post('/inventario-fisico/'.$session->id.'/confirmar', ['revision' => 1])->assertSessionHasErrors('lineas');
        $this->assertDatabaseHas('inventarios_fisicos', ['id' => $session->id, 'estado' => 'BORRADOR']);
        $this->assertDatabaseHas('existencias', ['lote_id' => $linea->lote_id, 'cantidad' => 10]);
        $this->assertDatabaseMissing('movimientos_stock', ['referencia_tipo' => 'inventario_fisico_detalle', 'referencia_id' => $linea->id]);
    }

    public function test_permisos_y_validacion_impiden_ajustes_sin_motivo(): void
    {
        [, , $session, $details] = $this->preparar();
        $this->put('/inventario-fisico/'.$session->id, ['revision' => 0, 'lineas' => [['id' => $details['LOTE-A']->id, 'cantidad' => 0, 'motivo' => '']]])->assertSessionHasErrors('lineas');
        $this->post('/inventario-fisico/'.$session->id.'/confirmar', ['revision' => 0])->assertSessionHasErrors('lineas');
        $this->actingAs(User::factory()->create(['role' => UserRole::TecnicoFarmacia]))->get('/inventario-fisico/'.$session->id)->assertOk()->assertDontSee('Guardar conteo')->assertDontSee('Confirmar toma');
        $this->get('/inventario')->assertSee('Revisar existencias')->assertSee('Inventario físico');
        $this->get('/inventario-fisico/'.$session->id.'/revisar')->assertForbidden();
        $this->put('/inventario-fisico/'.$session->id, ['revision' => 0, 'lineas' => []])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Vendedor]))->get('/inventario-fisico')->assertForbidden();
    }

    public function test_conteo_de_lote_vencido_sigue_fuera_de_existencias_disponibles(): void
    {
        [, , $session, $details] = $this->preparar();
        $this->put('/inventario-fisico/'.$session->id, ['revision' => 0, 'lineas' => [['id' => $details['LOTE-V']->id, 'cantidad' => 2, 'motivo' => 'Conteo vencido']]])->assertSessionHasNoErrors();
        $this->post('/inventario-fisico/'.$session->id.'/confirmar', ['revision' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('existencias', ['lote_id' => $details['LOTE-V']->lote_id, 'cantidad' => 2]);
        $this->get('/inventario')->assertDontSee('LOTE-V');
        $this->get('/inventario?estado=vencidos')->assertSee('LOTE-V');
    }
}
