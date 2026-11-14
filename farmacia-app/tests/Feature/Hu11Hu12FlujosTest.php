<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DashboardIndicadoresService;
use App\Services\HistorialReportesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class Hu11Hu12FlujosTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_cuenta_lotes_vigentes_y_detecta_quiebres_sin_configuracion(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 14));
        [$user, $site, $product] = $this->datosBase();
        foreach ([['vigente', '2026-11-20', 7], ['vencido', '2026-11-13', 9]] as [$numero, $fecha, $cantidad]) {
            $lote = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => $numero, 'fecha_vencimiento' => $fecha]);
            DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => $cantidad]);
        }
        $otro = DB::table('productos')->insertGetId(['categoria_id' => DB::table('categorias')->value('id'), 'nombre' => 'Sin unidades', 'codigo_barras' => '999']);
        $datos = app(DashboardIndicadoresService::class)->obtener();
        $this->assertEquals(7, $datos['productos']->firstWhere('id', $product)->cantidad);
        $this->assertEquals(7, $datos['categorias']->first()['cantidad']);
        $this->assertTrue($datos['quiebres']->contains('id', $otro));
        $this->assertFalse($datos['quiebres']->contains('id', $product));
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Unidades disponibles');
        $this->actingAs(User::factory()->create(['role' => UserRole::TecnicoFarmacia]))->get('/dashboard')->assertOk()->assertDontSee('Estado de la farmacia');
    }

    public function test_filtros_se_aplican_a_consulta_y_exportaciones(): void
    {
        [$user, $site, $product] = $this->datosBase();
        foreach (['2026-01-01', '2026-02-01'] as $i => $fecha) {
            $pedido = DB::table('pedidos')->insertGetId(['numero_orden' => 'P'.$i, 'establecimiento_id' => $site, 'usuario_id' => $user->id, 'fecha_emision' => $fecha, 'estado' => 'EMITIDO']);
            DB::table('pedido_detalle')->insert(['pedido_id' => $pedido, 'producto_id' => $product, 'cantidad_sugerida' => 2, 'cantidad_pedida' => 2]);
        }
        $filtros = ['tipo' => 'pedido', 'desde' => '2026-02-01', 'hasta' => '2026-02-28', 'producto' => $product, 'usuario' => $user->id];
        $filas = app(HistorialReportesService::class)->consultar($filtros)->get();
        $this->assertCount(1, $filas);
        $this->assertSame('P1', $filas->first()->referencia);
        $this->actingAs($user)->get('/reportes?'.http_build_query($filtros))->assertOk()->assertSee('P1')->assertDontSee('P0');
        $this->get('/reportes/pdf?'.http_build_query($filtros))->assertOk()->assertHeader('content-type', 'application/pdf');
        $response = $this->get('/reportes/excel?'.http_build_query($filtros))->assertOk();
        $archivo = tempnam(sys_get_temp_dir(), 'reporte');
        try {
            file_put_contents($archivo, $response->streamedContent());
            $hoja = IOFactory::load($archivo)->getActiveSheet();
            $this->assertSame('P1', $hoja->getCell('C6')->getValue());
            $this->assertNull($hoja->getCell('C7')->getValue());
        } finally {
            unlink($archivo);
        }
    }

    public function test_exportaciones_admiten_mas_de_mil_filas(): void
    {
        [$user, $site, $product] = $this->datosBase();
        $pedidos = [];
        for ($i = 0; $i < 1000; $i++) {
            $pedidos[] = ['numero_orden' => 'ORD'.$i, 'establecimiento_id' => $site, 'usuario_id' => $user->id, 'fecha_emision' => '2026-01-01', 'estado' => 'EMITIDO'];
        }
        foreach (array_chunk($pedidos, 100) as $bloque) {
            DB::table('pedidos')->insert($bloque);
        }
        $detalles = DB::table('pedidos')->pluck('id')->map(fn ($id) => ['pedido_id' => $id, 'producto_id' => $product, 'cantidad_sugerida' => 1, 'cantidad_pedida' => 1])->all();
        foreach (array_chunk($detalles, 100) as $bloque) {
            DB::table('pedido_detalle')->insert($bloque);
        }
        $this->actingAs($user)->get('/reportes/pdf?tipo=pedido')->assertOk();
        $extra = DB::table('pedidos')->insertGetId(['numero_orden' => 'ORD1000', 'establecimiento_id' => $site, 'usuario_id' => $user->id, 'fecha_emision' => '2026-01-01', 'estado' => 'EMITIDO']);
        DB::table('pedido_detalle')->insert(['pedido_id' => $extra, 'producto_id' => $product, 'cantidad_sugerida' => 1, 'cantidad_pedida' => 1]);
        $this->from('/reportes')->get('/reportes/pdf?tipo=pedido')->assertRedirect('/reportes')->assertSessionHasErrors('exportacion');
        $response = $this->get('/reportes/excel?tipo=pedido')->assertOk();
        $archivo = tempnam(sys_get_temp_dir(), 'reporte');
        try {
            file_put_contents($archivo, $response->streamedContent());
            $hoja = IOFactory::load($archivo)->getActiveSheet();
            $this->assertSame('1001', $hoja->getCell('F2')->getValue());
            $this->assertNotNull($hoja->getCell('C1006')->getValue());
        } finally {
            unlink($archivo);
        }

    }

    public function test_historial_reune_remesas_y_pedidos_y_aplica_filtros_a_ambos(): void
    {
        [$usuario, $establecimiento, $producto] = $this->datosBase();
        $lote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L1', 'fecha_vencimiento' => '2027-01-01']);
        $remesa = DB::table('remesas')->insertGetId(['guia_despacho' => 'GUIA-1', 'establecimiento_id' => $establecimiento, 'usuario_id' => $usuario->id, 'fecha_recepcion' => '2026-02-10', 'estado' => 'CONFIRMADA']);
        DB::table('remesa_detalle')->insert(['remesa_id' => $remesa, 'lote_id' => $lote, 'cantidad_despachada' => 3, 'cantidad_recibida' => 3]);
        $pedido = DB::table('pedidos')->insertGetId(['numero_orden' => 'PED-1', 'establecimiento_id' => $establecimiento, 'usuario_id' => $usuario->id, 'fecha_emision' => '2026-02-11', 'estado' => 'EMITIDO']);
        DB::table('pedido_detalle')->insert(['pedido_id' => $pedido, 'producto_id' => $producto, 'cantidad_sugerida' => 3, 'cantidad_pedida' => 3]);

        $filtros = ['desde' => '2026-02-01', 'hasta' => '2026-02-28', 'producto' => $producto, 'usuario' => $usuario->id];
        $resultado = app(HistorialReportesService::class)->consultar($filtros)->get();
        $this->assertEqualsCanonicalizing(['GUIA-1', 'PED-1'], $resultado->pluck('referencia')->all());
        $this->assertSame(['GUIA-1'], app(HistorialReportesService::class)->consultar([...$filtros, 'tipo' => 'remesa'])->pluck('referencia')->all());
        $this->assertSame(['PED-1'], app(HistorialReportesService::class)->consultar([...$filtros, 'tipo' => 'pedido'])->pluck('referencia')->all());
        $this->assertCount(0, app(HistorialReportesService::class)->consultar([...$filtros, 'hasta' => '2026-02-09'])->get());
    }

    private function datosBase(): array
    {
        $user = User::factory()->create(['role' => UserRole::Administrador]);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Analgésicos']);
        $product = DB::table('productos')->insertGetId(['categoria_id' => $categoria, 'nombre' => 'Producto', 'codigo_barras' => '123']);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'CES', 'nombre' => 'Centro']);

        return [$user, $site, $product];
    }
}
