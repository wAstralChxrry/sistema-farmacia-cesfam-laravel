<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CarroParoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Hu10RutasTest extends TestCase
{
    use RefreshDatabase;

    public function test_alertas_de_carro_sin_establecimiento_son_visibles_filtrables_y_gestionables_por_administrador(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $id = DB::table('insumos_carro_paro')->insertGetId(['tipo_carro' => 'TRATAMIENTO', 'nombre' => 'Insumo crítico ficticio', 'cantidad_actual' => 1, 'cantidad_minima' => 2, 'fecha_vencimiento' => today()->addDays(10)->toDateString()]);
        app(CarroParoService::class)->actualizarAlertas($id);
        $this->actingAs($tecnico)->get('/carro-paro')->assertSee('Registro anterior sin lote vinculado')->assertSee('Se descuenta de la ubicación seleccionada');
        $this->get('/alertas')->assertForbidden();
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get('/alertas?tipo=CARRO_STOCK')->assertOk()->assertSee('Carro: bajo mínimo')->assertSee('Carro de tratamiento')->assertSee('Insumo crítico ficticio')->assertDontSee('Revisar pedido para este establecimiento');
        $this->get('/alertas?tipo=CARRO_VENCIMIENTO')->assertOk()->assertSee('Carro: vencimiento')->assertSee('Insumo crítico ficticio');
        $id = DB::table('alertas')->where('tipo', 'CARRO_STOCK')->value('id');
        $this->post('/alertas/'.$id.'/resolver')->assertRedirect();
        $this->get('/alertas?estado=historial&tipo=CARRO_STOCK')->assertOk()->assertSee('Insumo crítico ficticio')->assertSee('Resuelta por');
    }

    public function test_resumen_refleja_el_carro_seleccionado(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        foreach ([['PARO', 'Paro ficticio', 0, 2], ['TRATAMIENTO', 'Tratamiento ficticio', 5, 2]] as [$carro, $nombre, $cantidad, $minimo]) {
            DB::table('insumos_carro_paro')->insert(['tipo_carro' => $carro, 'nombre' => $nombre, 'cantidad_actual' => $cantidad, 'cantidad_minima' => $minimo, 'fecha_vencimiento' => today()->addDays(90)->toDateString()]);
        }
        $this->actingAs($tecnico)->get('/carro-paro?carro=TRATAMIENTO')->assertOk()->assertViewHas('resumen', fn ($resumen) => $resumen === ['total' => 1, 'alerta' => 0, 'vencimiento' => 0])->assertSee('Tratamiento ficticio')->assertDontSee('Paro ficticio');
        $this->get('/carro-paro?carro=PARO')->assertOk()->assertViewHas('resumen', fn ($resumen) => $resumen === ['total' => 1, 'alerta' => 1, 'vencimiento' => 0]);
    }

    public function test_roles_permiten_consulta_al_qf_y_gestion_solo_al_tecnico(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $this->actingAs($tecnico)->get('/carro-paro')->assertOk()->assertSee('Agregar insumo');
        $this->actingAs($qf)->get('/carro-paro')->assertOk()->assertDontSee('Agregar insumo');
        $this->post('/carro-paro/insumos', [])->assertForbidden();
        $this->put('/carro-paro/insumos/1', [])->assertForbidden();
        $this->post('/carro-paro/insumos/1/reponer', [])->assertForbidden();
        $this->post('/carro-paro/insumos/1/ajustar', [])->assertForbidden();
        $this->post('/unidosis', [])->assertForbidden();
        foreach ([UserRole::Administrador, UserRole::Vendedor] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/carro-paro')->assertForbidden();
            $this->get('/unidosis/1/rotulo')->assertForbidden();
            $this->assertDatabaseHas('audit_events', ['actor_user_id' => $user->id, 'event_key' => 'authorization.denied']);
        }
        $this->get('/logout');
    }

    public function test_tecnico_registra_reposicion_y_preparacion_con_rotulo_imprimible(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $fecha = today()->addDays(10)->toDateString();
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Prueba HU10']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto ficticio', 'codigo_barras' => 'HU10RUTA', 'categoria_id' => $categoria, 'concentracion' => '500 mg', 'controlado' => false, 'stock_minimo' => 0]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'H10', 'nombre' => 'Centro ficticio']);
        $lote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'LOTE-HU10', 'fecha_vencimiento' => today()->addDays(30)->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'VITRINA', 'cantidad' => 10]);
        $traspaso = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'VITRINA', 'tipo_carro' => 'PARO', 'cantidad' => 1, 'cantidad_minima' => 3];
        $this->actingAs($tecnico)->post('/carro-paro/insumos', $traspaso)->assertRedirect('/carro-paro')->assertSessionHasNoErrors();
        $insumo = DB::table('insumos_carro_paro')->where('producto_id', $producto)->first();
        $this->assertNotNull($insumo);
        $this->get('/carro-paro')->assertOk()->assertSee('Producto ficticio')->assertSee('Bajo mínimo');
        $this->post('/carro-paro/insumos', [...$traspaso, 'solicitud_id' => (string) Str::uuid(), 'cantidad' => 4])->assertRedirect('/carro-paro')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $insumo->id, 'cantidad_actual' => 5]);
        $this->put('/carro-paro/insumos/'.$insumo->id, ['nombre' => 'Gasa corregida', 'cantidad_minima' => 6])->assertRedirect('/carro-paro')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $insumo->id, 'nombre' => 'Gasa corregida', 'cantidad_actual' => 5]);
        $this->assertDatabaseHas('carro_grupos', ['id' => $insumo->grupo_id, 'cantidad_minima' => 6]);
        $this->assertDatabaseHas('alertas', ['insumo_id' => $insumo->id, 'tipo' => 'CARRO_STOCK', 'estado' => 'ACTIVA']);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'carro.insumo_actualizado', 'actor_user_id' => $tecnico->id, 'entidad_id' => $insumo->id]);

        $this->post('/unidosis', ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'VITRINA', 'cantidad' => 3, 'fecha_vencimiento' => $fecha])->assertRedirect('/carro-paro')->assertSessionHasNoErrors();
        $unidosis = DB::table('unidosis')->where('producto_id', $producto)->first();
        $this->assertNotNull($unidosis);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 2]);
        $this->get('/unidosis/'.$unidosis->id.'/rotulo')->assertOk()->assertSee('Producto ficticio')->assertSee('500 mg')->assertSee('LOTE-HU10')->assertSee($fecha)->assertSee('Imprimir rótulo');
        DB::table('productos')->where('id', $producto)->update(['nombre' => 'Nombre modificado', 'concentracion' => '100 mg']);
        DB::table('lotes')->where('id', $lote)->update(['numero_lote' => 'LOTE-MODIFICADO']);
        $this->get('/unidosis/'.$unidosis->id.'/rotulo')->assertOk()->assertSee('Producto ficticio')->assertSee('500 mg')->assertSee('LOTE-HU10')->assertDontSee('Nombre modificado');
    }

    public function test_controlado_se_solicita_en_pantalla_y_qf_lo_autoriza(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia, 'name' => 'María Prueba']);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Controlados']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto controlado', 'codigo_barras' => 'H10CTRL', 'categoria_id' => $categoria, 'concentracion' => '5 mg', 'controlado' => true, 'stock_minimo' => 0]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'H10CTRL', 'nombre' => 'Centro']);
        $lote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'CTRL', 'fecha_vencimiento' => today()->addDays(30)->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 5]);
        $this->actingAs($tecnico)->post('/unidosis', ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 2, 'fecha_vencimiento' => today()->addDay()->toDateString()])->assertRedirect('/carro-paro')->assertSessionHasNoErrors();
        $id = DB::table('unidosis_controladas_solicitudes')->value('id');
        $this->get('/carro-paro')->assertSee('María Prueba')->assertSee('Producto controlado')->assertDontSee('Autorizar preparación');
        $this->post('/unidosis-controladas/'.$id.'/autorizar', ['password' => 'clave-prueba-segura'])->assertForbidden();
        $this->actingAs($qf)->get('/carro-paro')->assertOk()->assertSee('María Prueba')->assertSee('Autorizar preparación');
        $this->post('/unidosis-controladas/'.$id.'/autorizar', ['password' => 'clave-prueba-segura'])->assertRedirect('/carro-paro')->assertSessionHasNoErrors();
        $this->get('/controlados')->assertOk()->assertSee('Unidosis #');
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 3]);
    }
}
