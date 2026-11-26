<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AlertaService;
use App\Services\CarroParoService;
use App\Services\UnidosisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Hu10ServiciosTest extends TestCase
{
    use RefreshDatabase;

    private function tecnico(): User
    {
        return User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
    }

    private function inventario(bool $controlado = false): array
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Categoría ficticia']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Medicamento', 'concentracion' => '500 mg', 'codigo_barras' => 'HU10', 'categoria_id' => $categoria, 'controlado' => $controlado, 'stock_minimo' => 0]);
        $establecimiento = DB::table('establecimientos')->insertGetId(['codigo' => 'H10', 'nombre' => 'Centro']);
        $lote1 = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L1', 'fecha_vencimiento' => today()->addDays(10)->toDateString()]);
        $lote2 = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L2', 'fecha_vencimiento' => today()->addDays(20)->toDateString()]);
        foreach ([$lote1, $lote2] as $lote) {
            DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 3]);
        }

        return [$producto, $establecimiento, $lote1, $lote2];
    }

    public function test_producto_inactivo_no_se_prepara_como_unidosis(): void
    {
        [$producto, $establecimiento, $lote] = $this->inventario();
        DB::table('productos')->where('id', $producto)->update(['activo' => false]);
        try {
            app(UnidosisService::class)->preparar(['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 2, 'fecha_vencimiento' => today()->toDateString()], $this->tecnico());
            $this->fail('Un producto inactivo no puede iniciar una preparación.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('producto_id', $exception->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 3]);
        $this->assertDatabaseCount('unidosis', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_reposicion_y_ajuste_registran_usuario_y_alertas_sin_duplicados(): void
    {
        $usuario = $this->tecnico();
        $service = app(CarroParoService::class);
        [$producto, $establecimiento, $lote] = $this->inventario();
        $data = ['tipo_carro' => 'PARO', 'solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 1, 'cantidad_minima' => 2];
        $service->crear($data, $usuario);
        $id = DB::table('insumos_carro_paro')->where('lote_id', $lote)->value('id');
        $this->assertDatabaseHas('alertas', ['insumo_id' => $id, 'tipo' => 'CARRO_STOCK', 'estado' => 'ACTIVA']);
        app(AlertaService::class)->revisar();
        $this->assertSame(1, DB::table('alertas')->where('insumo_id', $id)->where('tipo', 'CARRO_STOCK')->count());
        $service->crear([...$data, 'solicitud_id' => (string) Str::uuid(), 'cantidad' => 2], $usuario);
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $id, 'cantidad_actual' => 3]);
        $this->assertDatabaseHas('alertas', ['insumo_id' => $id, 'tipo' => 'CARRO_STOCK', 'estado' => 'SUPERADA']);
        $service->ajustar($id, 1, 'Uso de prueba', $usuario, 3);
        $this->assertSame(2, DB::table('alertas')->where('insumo_id', $id)->where('tipo', 'CARRO_STOCK')->count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'carro.traspasado', 'actor_user_id' => $usuario->id]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'carro.insumo_ajustado', 'actor_user_id' => $usuario->id, 'entidad_id' => $id]);
    }

    public function test_vencimiento_se_detecta_al_ejecutar_la_revision_diaria(): void
    {
        $service = app(CarroParoService::class);
        $id = DB::table('insumos_carro_paro')->insertGetId(['nombre' => 'Insumo previo', 'cantidad_actual' => 1, 'cantidad_minima' => 1, 'fecha_vencimiento' => today()->addDays(31)->toDateString()]);
        $service->actualizarAlertas($id);
        $this->assertDatabaseMissing('alertas', ['insumo_id' => $id, 'tipo' => 'CARRO_VENCIMIENTO']);
        $this->travel(1)->days();
        app(AlertaService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['insumo_id' => $id, 'tipo' => 'CARRO_VENCIMIENTO', 'estado' => 'ACTIVA']);
    }

    public function test_registro_historico_no_admite_reposicion_sin_trazabilidad(): void
    {
        $service = app(CarroParoService::class);
        $usuario = $this->tecnico();
        $id = DB::table('insumos_carro_paro')->insertGetId(['nombre' => 'Insumo previo', 'cantidad_actual' => 1, 'cantidad_minima' => 1, 'fecha_vencimiento' => today()->addDay()->toDateString()]);
        try {
            $service->reponer($id, 2, today()->addDays(3)->toDateString(), $usuario);
            $this->fail('No debe admitirse reposición manual.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('insumos_carro_paro', ['id' => $id, 'cantidad_actual' => 1]);
        }
        $service->ajustar($id, 0, 'Descarte', $usuario, 1);
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $id, 'cantidad_actual' => 0]);
    }

    public function test_unidosis_descuenta_en_orden_fefo_y_guarda_datos_del_rotulo(): void
    {
        [$producto, $establecimiento, $lote1, $lote2] = $this->inventario();
        $usuario = $this->tecnico();
        $ids = app(UnidosisService::class)->preparar(['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 5, 'fecha_vencimiento' => today()->addDays(5)->toDateString()], $usuario);
        $this->assertCount(2, $ids);
        $this->assertDatabaseHas('unidosis', ['id' => $ids[0], 'lote_id' => $lote1, 'cantidad' => 3, 'producto_nombre' => 'Medicamento', 'producto_concentracion' => '500 mg', 'lote_numero' => 'L1', 'usuario_id' => $usuario->id]);
        $this->assertDatabaseHas('unidosis', ['id' => $ids[1], 'lote_id' => $lote2, 'cantidad' => 2]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote1, 'cantidad' => 0]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote2, 'cantidad' => 1]);
        $this->assertDatabaseHas('movimientos_stock', ['lote_id' => $lote1, 'tipo' => 'unidosis_salida', 'cantidad' => 3, 'referencia_tipo' => 'unidosis', 'referencia_id' => $ids[0]]);
        $this->assertDatabaseHas('audit_events', ['actor_user_id' => $usuario->id, 'event_key' => 'unidosis.preparada', 'entidad_id' => $ids[0]]);
        $this->assertNotSame(DB::table('unidosis')->where('id', $ids[0])->value('rotulo_codigo'), DB::table('unidosis')->where('id', $ids[1])->value('rotulo_codigo'));
    }

    public function test_reenviar_misma_preparacion_no_descuenta_dos_veces(): void
    {
        [$producto, $establecimiento, $lote] = $this->inventario();
        $usuario = $this->tecnico();
        $data = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 2, 'fecha_vencimiento' => today()->toDateString()];
        $service = app(UnidosisService::class);
        $ids = $service->preparar($data, $usuario);
        $this->assertSame($ids, $service->preparar($data, $usuario));
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 1]);
        $this->assertDatabaseCount('unidosis', 1);
        $this->assertDatabaseCount('movimientos_stock', 1);
        try {
            $service->preparar([...$data, 'cantidad' => 1], $usuario);
            $this->fail('La solicitud no debe poder reutilizarse con otros datos.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('solicitud_id', $exception->errors());
        }
    }

    public function test_rechaza_vencimiento_posterior_al_lote_sin_descontar_stock(): void
    {
        [$producto, $establecimiento, $lote] = $this->inventario();
        try {
            app(UnidosisService::class)->preparar(['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 2, 'fecha_vencimiento' => today()->addDays(11)->toDateString()], $this->tecnico());
            $this->fail('El rótulo no puede vencer después del lote.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('fecha_vencimiento', $exception->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 3]);
        $this->assertDatabaseCount('unidosis', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_stock_insuficiente_o_vencido_no_deja_movimientos_parciales(): void
    {
        [$producto, $establecimiento, $lote1, $lote2] = $this->inventario();
        DB::table('lotes')->where('id', $lote1)->update(['fecha_vencimiento' => today()->subDay()->toDateString()]);
        try {
            app(UnidosisService::class)->preparar(['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 4, 'fecha_vencimiento' => today()->toDateString()], $this->tecnico());
            $this->fail('El lote vencido no debe estar disponible.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cantidad', $exception->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote1, 'cantidad' => 3]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote2, 'cantidad' => 3]);
        $this->assertDatabaseCount('unidosis', 0);
        $this->assertDatabaseCount('unidosis_preparaciones', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_ajuste_requiere_motivo_no_vacio(): void
    {
        $service = app(CarroParoService::class);
        $usuario = $this->tecnico();
        $id = DB::table('insumos_carro_paro')->insertGetId(['nombre' => 'Insumo previo', 'cantidad_actual' => 2, 'cantidad_minima' => 1, 'fecha_vencimiento' => today()->addDays(60)->toDateString()]);
        try {
            $service->ajustar($id, 1, '   ', $usuario, 2);
            $this->fail('El motivo es obligatorio.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('motivo', $exception->errors());
        }
        $this->assertDatabaseHas('insumos_carro_paro', ['id' => $id, 'cantidad_actual' => 2]);
    }

    public function test_unidosis_saldo_insuficiente_persiste_alerta_sin_duplicar(): void
    {
        [$producto, $establecimiento, $lote] = $this->inventario(true);
        $tecnico = $this->tecnico();
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        $service = app(UnidosisService::class);
        $service->preparar(['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 1, 'fecha_vencimiento' => today()->toDateString()], $tecnico);
        $id = DB::table('unidosis_controladas_solicitudes')->value('id');
        DB::table('libro_controlados')->insert(['tipo' => 'SALIDA', 'producto_id' => $producto, 'lote_id' => $lote, 'qf_usuario_id' => $qf->id, 'cantidad' => 1, 'saldo_resultante' => 0, 'fecha_hora' => now()]);
        for ($i = 0; $i < 2; $i++) {
            try {
                $service->autorizarControlada($id, $qf, 'clave-prueba-segura');
                $this->fail('No debe autorizar sin saldo contable.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('stock', $e->errors());
            }
        }
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'DESCUADRE_LIBRO')->where('producto_id', $producto)->count());
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 3]);
        $this->assertDatabaseHas('unidosis_controladas_solicitudes', ['id' => $id, 'estado' => 'PENDIENTE']);
    }

    public function test_controlado_espera_autorizacion_y_registra_salida_en_libro(): void
    {
        [$producto, $establecimiento, $lote] = $this->inventario(true);
        $tecnico = $this->tecnico();
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        $service = app(UnidosisService::class);
        $data = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 1, 'fecha_vencimiento' => today()->toDateString()];
        $this->assertSame([], $service->preparar($data, $tecnico));
        $this->assertSame([], $service->preparar($data, $tecnico));
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 3]);
        $this->assertDatabaseCount('unidosis_controladas_solicitudes', 1);
        $this->assertDatabaseCount('libro_controlados', 0);
        $id = DB::table('unidosis_controladas_solicitudes')->value('id');
        try {
            $service->autorizarControlada($id, $qf, 'incorrecta');
            $this->fail('No debe autorizar con contraseña incorrecta.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('unidosis_controladas_solicitudes', ['id' => $id, 'estado' => 'PENDIENTE']);
        }
        $ids = $service->autorizarControlada($id, $qf, 'clave-prueba-segura');
        $this->assertCount(1, $ids);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 2]);
        $this->assertDatabaseHas('unidosis_controladas_solicitudes', ['id' => $id, 'estado' => 'AUTORIZADA', 'qf_usuario_id' => $qf->id]);
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $producto, 'lote_id' => $lote, 'qf_usuario_id' => $qf->id, 'saldo_resultante' => 5]);
        $this->assertDatabaseHas('unidosis_libro_controlados', ['unidosis_id' => $ids[0]]);
        $this->assertSame($ids, $service->preparar($data, $tecnico));
        $this->assertDatabaseCount('libro_controlados', 1);
        try {
            $service->autorizarControlada($id, $qf, 'clave-prueba-segura');
            $this->fail('La solicitud no puede autorizarse dos veces.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('libro_controlados', 1);
        }
    }

    public function test_controlado_revalida_stock_antes_de_autorizar(): void
    {
        [$producto, $establecimiento, $lote1, $lote2] = $this->inventario(true);
        $tecnico = $this->tecnico();
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        $service = app(UnidosisService::class);
        $service->preparar(['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 5, 'fecha_vencimiento' => today()->toDateString()], $tecnico);
        $id = DB::table('unidosis_controladas_solicitudes')->value('id');
        DB::table('existencias')->where('lote_id', $lote2)->update(['cantidad' => 0]);
        try {
            $service->autorizarControlada($id, $qf, 'clave-prueba-segura');
            $this->fail('No debe autorizar sin stock suficiente.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('unidosis_controladas_solicitudes', ['id' => $id, 'estado' => 'PENDIENTE']);
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote1, 'cantidad' => 3]);
        $this->assertDatabaseCount('unidosis', 0);
        $this->assertDatabaseCount('libro_controlados', 0);
    }

    public function test_solicitud_cancelada_no_puede_autorizarse_ni_reutilizarse(): void
    {
        [$producto, $establecimiento, $lote] = $this->inventario(true);
        $tecnico = $this->tecnico();
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        $service = app(UnidosisService::class);
        $data = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => 'BODEGA', 'cantidad' => 1, 'fecha_vencimiento' => today()->toDateString()];
        $service->preparar($data, $tecnico);
        $id = DB::table('unidosis_controladas_solicitudes')->value('id');
        $service->cancelarControlada($id, $tecnico);
        try {
            $service->autorizarControlada($id, $qf, 'clave-prueba-segura');
            $this->fail('No debe autorizar una solicitud cancelada.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('unidosis_controladas_solicitudes', ['id' => $id, 'estado' => 'CANCELADA']);
        }
        try {
            $service->preparar($data, $tecnico);
            $this->fail('No debe reutilizar una solicitud cancelada.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 3]);
        }
        $this->assertDatabaseCount('libro_controlados', 0);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'unidosis.solicitud_cancelada', 'entidad_id' => $id]);
    }

    public function test_qf_no_puede_modificar_el_carro(): void
    {
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $this->assertTrue($qf->hasPermission('carro.consultar'));
        $this->assertFalse($qf->hasPermission('carro.gestionar'));
        $this->expectException(HttpException::class);
        app(CarroParoService::class)->crear(['nombre' => 'Insumo', 'cantidad_actual' => 1, 'cantidad_minima' => 1, 'fecha_vencimiento' => today()->toDateString()], $qf);
    }
}
