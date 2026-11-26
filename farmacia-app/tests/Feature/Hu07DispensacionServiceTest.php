<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DispensacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Hu07DispensacionServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $tecnico;

    private array $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Ficticia']);
        $product = DB::table('productos')->insertGetId(['nombre' => 'Prueba', 'codigo_barras' => 'PRUEBA', 'categoria_id' => $category, 'controlado' => false, 'stock_minimo' => 0]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'E1', 'nombre' => 'Centro']);
        $patient = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente ficticio', 'telefono' => '12345678']);
        $program = DB::table('programas_salud')->insertGetId(['codigo' => 'GES', 'nombre' => 'GES']);
        DB::table('cuotas_paciente')->insert(['paciente_id' => $patient, 'programa_id' => $program, 'producto_id' => $product, 'periodo' => now()->format('Y-m'), 'cantidad_mensual' => 10, 'cantidad_usada' => 0]);
        $recipe = DB::table('recetas')->insertGetId(['paciente_id' => $patient, 'numero' => 'R1', 'prescriptor' => 'Prueba', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDays(90)->toDateString()]);
        DB::table('receta_productos')->insert(['receta_id' => $recipe, 'producto_id' => $product]);
        foreach ([['L2', 60, 'VITRINA', 10], ['L1', 30, 'BODEGA', 4], ['L0', -1, 'VITRINA', 20]] as [$name, $days, $location, $amount]) {
            $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => $name, 'fecha_vencimiento' => today()->addDays($days)->toDateString()]);
            DB::table('existencias')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => $location, 'cantidad' => $amount]);
        }
        $this->request = ['solicitud_id' => (string) Str::uuid(), 'paciente_id' => $patient, 'receta_id' => $recipe, 'establecimiento_id' => $site, 'lineas' => [['producto_id' => $product, 'programa_id' => $program, 'cantidad' => 6]]];
    }

    public function test_confirma_por_fefo_y_solicitud_repetida_no_duplica(): void
    {
        $service = app(DispensacionService::class);
        $id = $service->registrar($this->request, $this->tecnico);
        $this->assertSame($id, $service->registrar($this->request, $this->tecnico));
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'CONFIRMADA', 'numero_comprobante' => null, 'total' => 0]);
        $first = DB::table('lotes')->where('numero_lote', 'L1')->value('id');
        $second = DB::table('lotes')->where('numero_lote', 'L2')->value('id');
        $this->assertDatabaseHas('existencias', ['lote_id' => $first, 'ubicacion' => 'BODEGA', 'cantidad' => 0]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $second, 'ubicacion' => 'VITRINA', 'cantidad' => 8]);
        $this->assertSame(6, DB::table('cuotas_paciente')->value('cantidad_usada'));
        $this->assertSame(2, DB::table('dispensacion_detalle')->where('dispensacion_id', $id)->count());
        $this->assertSame(4, DB::table('movimientos_stock')->count());
        $this->assertDatabaseHas('audit_events', ['event_key' => 'dispensacion.registrada', 'entidad_id' => $id]);
    }

    public function test_receta_sin_detalle_bloquea_y_tecnico_puede_registrar_medicamentos(): void
    {
        DB::table('receta_productos')->delete();
        try {
            app(DispensacionService::class)->registrar($this->request, $this->tecnico);
            $this->fail('No debe dispensar sin detalle prescrito.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('receta_id', $exception->errors());
        }
        $this->assertDatabaseCount('dispensaciones', 0);
        $recipe = $this->request['receta_id'];
        $data = ['productos' => [$this->request['lineas'][0]['producto_id']]];
        $vendedor = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($vendedor)->withSession(['mostrador.paciente_id' => $this->request['paciente_id']])->post("/mostrador/recetas/{$recipe}/productos", $data)->assertForbidden();
        $this->actingAs($this->tecnico)->withSession(['mostrador.paciente_id' => $this->request['paciente_id']])->post("/mostrador/recetas/{$recipe}/productos", $data)->assertRedirect('/mostrador');
        $this->assertDatabaseHas('audit_events', ['event_key' => 'receta.productos_registrados', 'entidad_id' => $recipe]);
        $this->post("/mostrador/recetas/{$recipe}/productos", $data)->assertRedirect('/mostrador')->assertSessionHasNoErrors();
        $this->assertGreaterThan(0, app(DispensacionService::class)->registrar($this->request, $this->tecnico));
        $this->post("/mostrador/recetas/{$recipe}/productos", $data)->assertSessionHasErrors('receta');
    }

    public function test_no_despacha_un_producto_ausente_de_la_receta(): void
    {
        $otro = DB::table('productos')->insertGetId(['nombre' => 'No prescrito', 'codigo_barras' => 'OTRO', 'categoria_id' => DB::table('categorias')->value('id'), 'controlado' => false, 'stock_minimo' => 0]);
        $datos = $this->request;
        $datos['lineas'][0]['producto_id'] = $otro;
        try {
            app(DispensacionService::class)->registrar($datos, $this->tecnico);
            $this->fail('No debe dispensar productos ausentes de la receta.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('receta_id', $exception->errors());
        }
        $this->assertDatabaseCount('dispensaciones', 0);
    }

    public function test_exceso_y_controlados_quedan_pendientes_sin_stock_ni_boleta(): void
    {
        DB::table('cuotas_paciente')->update(['cantidad_mensual' => 2]);
        $id = app(DispensacionService::class)->registrar([...$this->request, 'justificacion_cuota' => 'Motivo ficticio'], $this->tecnico);
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION', 'numero_comprobante' => null]);
        $this->assertSame(0, DB::table('cuotas_paciente')->value('cantidad_usada'));
        $this->assertSame(0, DB::table('movimientos_stock')->count());
        $this->assertSame(34, (int) DB::table('existencias')->sum('cantidad'));
    }

    public function test_rechaza_receta_vencida_y_no_modifica_stock(): void
    {
        DB::table('recetas')->update(['vigente_hasta' => today()->subDay()->toDateString()]);
        try {
            app(DispensacionService::class)->registrar($this->request, $this->tecnico);
            $this->fail('Se aceptó una receta vencida.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receta_id', $e->errors());
        }
        $this->assertSame(0, DB::table('dispensaciones')->count());
        $this->assertSame(0, DB::table('movimientos_stock')->count());
    }

    public function test_vendedor_no_puede_dispensar_controlado(): void
    {
        DB::table('productos')->update(['controlado' => true]);
        $seller = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->expectException(ValidationException::class);
        app(DispensacionService::class)->registrar($this->request, $seller);
    }

    public function test_programa_no_habilitado_no_otorga_gratuidad(): void
    {
        DB::table('programas_salud')->update(['codigo' => 'OTRO']);
        try {
            app(DispensacionService::class)->registrar($this->request, $this->tecnico);
            $this->fail('Se aceptó gratuidad en un programa no habilitado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lineas', $e->errors());
        }
        $this->assertSame(0, DB::table('dispensaciones')->count());
        $this->assertSame(0, DB::table('movimientos_stock')->count());
    }

    public function test_exceso_sin_justificacion_no_guarda_cambios(): void
    {
        DB::table('cuotas_paciente')->update(['cantidad_mensual' => 2]);
        try {
            app(DispensacionService::class)->registrar($this->request, $this->tecnico);
            $this->fail('Se aceptó el exceso sin justificación.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('justificacion_cuota', $e->errors());
        }
        $this->assertSame(0, DB::table('dispensaciones')->count());
        $this->assertSame(0, DB::table('movimientos_stock')->count());
    }

    public function test_solicitud_no_se_puede_reutilizar_con_otra_cantidad(): void
    {
        $service = app(DispensacionService::class);
        $service->registrar($this->request, $this->tecnico);
        $changed = $this->request;
        $changed['lineas'][0]['cantidad'] = 1;
        try {
            $service->registrar($changed, $this->tecnico);
            $this->fail('Se reutilizó un identificador con datos distintos.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('solicitud_id', $e->errors());
        }
        $this->assertSame(1, DB::table('dispensaciones')->count());
        $this->assertSame(6, DB::table('cuotas_paciente')->value('cantidad_usada'));
    }

    public function test_identificador_no_expone_dispensacion_a_otro_usuario(): void
    {
        $service = app(DispensacionService::class);
        $service->registrar($this->request, $this->tecnico);
        $other = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        try {
            $service->registrar($this->request, $other);
            $this->fail('Se aceptó la solicitud de otro usuario.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('solicitud_id', $e->errors());
        }
        $this->assertSame(1, DB::table('dispensaciones')->count());
        $this->assertSame(6, DB::table('cuotas_paciente')->value('cantidad_usada'));
    }

    public function test_receta_de_retencion_no_descuenta_ni_emite(): void
    {
        DB::table('recetas')->update(['tipo' => 'RETENCION']);
        $id = app(DispensacionService::class)->registrar($this->request, $this->tecnico);
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION', 'numero_comprobante' => null]);
        $this->assertSame(0, DB::table('movimientos_stock')->count());
        $this->assertSame(0, DB::table('cuotas_paciente')->value('cantidad_usada'));
    }

    public function test_controlado_del_tecnico_queda_pendiente(): void
    {
        DB::table('productos')->update(['controlado' => true]);
        $id = app(DispensacionService::class)->registrar($this->request, $this->tecnico);
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION', 'numero_comprobante' => null]);
        $this->assertSame(0, DB::table('movimientos_stock')->count());
        $this->assertSame(0, DB::table('cuotas_paciente')->value('cantidad_usada'));
    }

    public function test_stock_insuficiente_no_genera_cambios(): void
    {
        DB::table('existencias')->where('ubicacion', 'BODEGA')->update(['cantidad' => 0]);
        DB::table('existencias')->where('ubicacion', 'VITRINA')->update(['cantidad' => 0]);
        try {
            app(DispensacionService::class)->registrar($this->request, $this->tecnico);
            $this->fail('Se aceptó una dispensación sin stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lineas', $e->errors());
        }
        $this->assertSame(0, DB::table('dispensaciones')->count());
        $this->assertSame(0, DB::table('cuotas_paciente')->value('cantidad_usada'));
        $this->assertSame(0, DB::table('movimientos_stock')->count());
    }

    public function test_receta_de_otro_paciente_es_rechazada(): void
    {
        $otherPatient = DB::table('pacientes')->insertGetId(['rut' => '11111111-1', 'nombre' => 'Otra persona ficticia', 'telefono' => '12345678']);
        DB::table('recetas')->update(['paciente_id' => $otherPatient]);
        $this->expectException(ValidationException::class);
        app(DispensacionService::class)->registrar($this->request, $this->tecnico);
    }
}
