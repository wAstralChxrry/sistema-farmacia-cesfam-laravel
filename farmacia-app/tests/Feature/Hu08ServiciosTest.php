<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AutorizacionControladosService;
use App\Services\DispensacionService;
use App\Services\LibroControladosService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Hu08ServiciosTest extends TestCase
{
    use RefreshDatabase;

    public function test_saldo_insuficiente_guarda_una_sola_alerta_despues_del_rollback(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $producto, $lote] = $this->pendiente($tech);
        DB::table('libro_controlados')->insert(['tipo' => 'SALIDA', 'producto_id' => $producto, 'lote_id' => $lote, 'qf_usuario_id' => $qf->id, 'cantidad' => 1, 'saldo_resultante' => 0, 'fecha_hora' => now()]);
        for ($i = 0; $i < 2; $i++) {
            try {
                app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
                $this->fail('No debe autorizar con saldo insuficiente.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('stock', $e->errors());
            }
        }
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'DESCUADRE_LIBRO')->where('producto_id', $producto)->where('estado', 'ACTIVA')->count());
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 10]);
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION']);
    }

    public function test_autorizacion_rechaza_cambio_de_productos_prescritos(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $producto, $lote] = $this->pendiente($tech);
        DB::table('receta_productos')->where('producto_id', $producto)->delete();
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('La receta cambió y no debe autorizarse.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('receta', $e->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lote, 'cantidad' => 10]);
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION']);
    }

    public function test_apertura_exige_stock_confirmado_y_conserva_registro(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $producto] = $this->pendiente($tech);
        $servicio = app(LibroControladosService::class);
        try {
            $servicio->abrir($producto, 9, 'Conteo de prueba', $qf, 'clave-prueba-segura');
            $this->fail('Debe rechazar saldos que no coinciden.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('saldo', $e->errors());
        }
        $servicio->abrir($producto, 10, 'Conteo de prueba', $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('controlados_aperturas', ['producto_id' => $producto, 'saldo_inicial' => 10, 'qf_usuario_id' => $qf->id]);
        DB::table('existencias')->update(['cantidad' => 11]);
        app(\App\Services\DescuadreControladosService::class)->revisar();
        $this->assertDatabaseHas('alertas', ['producto_id' => $producto, 'tipo' => 'DESCUADRE_LIBRO']);
        DB::table('existencias')->update(['cantidad' => 10]);
        app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $producto, 'saldo_resultante' => 7]);
        $this->expectException(QueryException::class);
        DB::table('controlados_aperturas')->where('producto_id', $producto)->delete();
    }

    public function test_salida_conserva_descuadre_existente_en_vez_de_reemplazar_saldo(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $product, $lot] = $this->pendiente($tech);
        DB::table('libro_controlados')->insert(['tipo' => 'SALIDA', 'producto_id' => $product, 'lote_id' => $lot, 'qf_usuario_id' => $qf->id, 'cantidad' => 1, 'saldo_resultante' => 8, 'fecha_hora' => now()]);
        app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $product, 'cantidad' => 3, 'saldo_resultante' => 5]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 7]);
        $this->assertDatabaseHas('alertas', ['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $product]);
    }

    private function pendiente(User $technician, bool $controlled = true): array
    {
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Prueba HU08']);
        $product = DB::table('productos')->insertGetId(['nombre' => 'Simulado', 'codigo_barras' => 'HU08', 'categoria_id' => $category, 'controlado' => $controlled, 'stock_minimo' => 0]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'HU08', 'nombre' => 'Centro']);
        $patient = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Prueba', 'telefono' => '00000000']);
        $program = DB::table('programas_salud')->insertGetId(['codigo' => 'GES', 'nombre' => 'GES']);
        DB::table('cuotas_paciente')->insert(['paciente_id' => $patient, 'programa_id' => $program, 'producto_id' => $product, 'periodo' => now()->format('Y-m'), 'cantidad_mensual' => 10, 'cantidad_usada' => 0]);
        $recipe = DB::table('recetas')->insertGetId(['numero' => 'HU08', 'paciente_id' => $patient, 'prescriptor' => 'Prueba', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDays(30)->toDateString()]);
        DB::table('receta_productos')->insert(['receta_id' => $recipe, 'producto_id' => $product]);
        $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'HU08', 'fecha_vencimiento' => today()->addDays(30)->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 10]);
        $id = app(DispensacionService::class)->registrar(['solicitud_id' => (string) Str::uuid(), 'paciente_id' => $patient, 'receta_id' => $recipe, 'establecimiento_id' => $site, 'lineas' => [['producto_id' => $product, 'programa_id' => $program, 'cantidad' => 3]]], $technician);

        return [$id, $product, $lot, $site];
    }

    public function test_autoriza_una_vez_y_registra_salida_y_cuota(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $product, $lot, $site] = $this->pendiente($tech);
        app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'CONFIRMADA', 'qf_autoriza_id' => $qf->id]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 7]);
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $product, 'lote_id' => $lot, 'tipo' => 'SALIDA', 'cantidad' => 3, 'saldo_resultante' => 7, 'qf_usuario_id' => $qf->id]);
        $this->assertSame(3, DB::table('cuotas_paciente')->value('cantidad_usada'));
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('No debe autorizar dos veces.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('dispensacion', $exception->errors());
        }
        $this->assertSame(1, DB::table('libro_controlados')->count());
    }

    public function test_qf_revisa_y_autoriza_desde_las_rutas_y_consulta_el_libro(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $producto, $lote] = $this->pendiente($tecnico);

        $this->actingAs($qf)->get('/autorizaciones')->assertOk()->assertSee('Solicitud #'.$id);
        $this->get('/autorizaciones/'.$id)->assertOk()->assertSee('Simulado')->assertSee('HU08');
        $this->post('/autorizaciones/'.$id, ['password' => 'clave-prueba-segura'])->assertRedirect('/mostrador/'.$id);
        $this->get('/controlados')->assertOk()->assertSee('Simulado')->assertSee('HU08');
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $producto, 'lote_id' => $lote, 'tipo' => 'SALIDA']);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'controlados.autorizado', 'actor_user_id' => $qf->id]);
    }

    public function test_qf_no_puede_autorizar_su_propia_solicitud(): void
    {
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id] = $this->pendiente($qf);
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('No se permite autoautorización.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('dispensacion', $exception->errors());
        }
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION']);
        $this->assertSame(0, DB::table('libro_controlados')->count());
    }

    public function test_correccion_agrega_asiento_y_no_cambia_stock(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $product, $lot] = $this->pendiente($tech);
        app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
        $original = DB::table('libro_controlados')->value('id');
        $correction = app(LibroControladosService::class)->corregir($original, 2, 'Rectificación de prueba', $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('libro_controlados', ['id' => $original, 'tipo' => 'SALIDA', 'saldo_resultante' => 7]);
        $this->assertDatabaseHas('libro_controlados', ['id' => $correction, 'corrige_id' => $original, 'tipo' => 'CORRECCION', 'cantidad' => 2, 'saldo_resultante' => 9]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 7]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'controlados.corregido', 'entidad_id' => $correction]);
        $this->assertDatabaseHas('alertas', ['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $product]);
    }

    public function test_contrasena_incorrecta_no_mueve_stock_y_se_audita(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, , $lot] = $this->pendiente($tech);
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'incorrecta');
            $this->fail('Se aceptó una clave incorrecta.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 10]);
        $this->assertDatabaseHas('audit_events', ['event_key' => 'controlados.autenticacion_rechazada', 'actor_user_id' => $qf->id]);
        $this->assertSame(0, DB::table('libro_controlados')->count());
    }

    public function test_stock_insuficiente_al_autorizar_no_confirma(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, , $lot] = $this->pendiente($tech);
        DB::table('existencias')->where('lote_id', $lot)->update(['cantidad' => 1]);
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('No se debe autorizar sin stock suficiente.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('stock', $exception->errors());
        }
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION']);
        $this->assertSame(0, DB::table('libro_controlados')->count());
        $this->assertSame(0, DB::table('cuotas_paciente')->value('cantidad_usada'));
    }

    public function test_rechaza_receta_vencida_sin_cambios(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, , $lot] = $this->pendiente($tech);
        DB::table('recetas')->where('id', DB::table('dispensaciones')->where('id', $id)->value('receta_id'))->update(['vigente_hasta' => today()->subDay()->toDateString()]);
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('No se debe autorizar una receta vencida.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('receta', $exception->errors());
        }
        $this->assertDatabaseHas('existencias', ['lote_id' => $lot, 'cantidad' => 10]);
        $this->assertSame(0, DB::table('movimientos_stock')->count());
        $this->assertSame(0, DB::table('libro_controlados')->count());
    }

    public function test_revalida_periodo_de_cuota_y_no_confirma_periodo_distinto(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id] = $this->pendiente($tech);
        DB::table('dispensaciones')->where('id', $id)->update(['fecha_hora' => now()->subMonthNoOverflow()]);
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('No se debe usar una cuota de otro período.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('dispensacion', $exception->errors());
        }
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'PENDIENTE_AUTORIZACION']);
        $this->assertSame(0, DB::table('movimientos_stock')->count());
        $this->assertSame(0, DB::table('libro_controlados')->count());
    }

    public function test_retencion_con_tercero_exige_respaldo_existente(): void
    {
        Storage::fake('local');
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id] = $this->pendiente($tech);
        DB::table('recetas')->where('id', DB::table('dispensaciones')->where('id', $id)->value('receta_id'))->update(['tipo' => 'RETENCION']);
        DB::table('terceros_retiro')->insert(['dispensacion_id' => $id, 'rut' => '11111111-1', 'nombre' => 'Persona ficticia', 'relacion' => 'Familiar', 'documento_ruta' => 'terceros-respaldos/prueba.pdf']);
        try {
            app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
            $this->fail('No debe autorizar sin documento.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tercero', $exception->errors());
        }
        $this->assertSame(0, DB::table('movimientos_stock')->count());
        Storage::disk('local')->put('terceros-respaldos/prueba.pdf', '%PDF-1.4 prueba');
        app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'CONFIRMADA', 'qf_autoriza_id' => $qf->id]);
        $this->assertDatabaseHas('terceros_retiro', ['dispensacion_id' => $id, 'documento_ruta' => 'terceros-respaldos/prueba.pdf']);
    }

    public function test_otro_qf_puede_autorizar_y_libro_no_se_modifica(): void
    {
        $registrar = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $approver = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id] = $this->pendiente($registrar);
        app(AutorizacionControladosService::class)->autorizar($id, $approver, 'clave-prueba-segura');
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'estado' => 'CONFIRMADA', 'qf_autoriza_id' => $approver->id]);
        $entry = DB::table('libro_controlados')->value('id');
        try {
            DB::table('libro_controlados')->where('id', $entry)->update(['cantidad' => 99]);
            $this->fail('El libro debe impedir actualizaciones.');
        } catch (QueryException) {
            $this->assertDatabaseHas('libro_controlados', ['id' => $entry, 'cantidad' => 3]);
        }
        try {
            DB::table('libro_controlados')->where('id', $entry)->delete();
            $this->fail('El libro debe impedir eliminaciones.');
        } catch (QueryException) {
            $this->assertDatabaseHas('libro_controlados', ['id' => $entry]);
        }
    }

    public function test_vuelve_a_seleccionar_lote_fefo_al_autorizar(): void
    {
        $tech = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        [$id, $product, $oldLot, $site] = $this->pendiente($tech);
        DB::table('lotes')->where('id', $oldLot)->update(['fecha_vencimiento' => today()->subDay()->toDateString()]);
        $newLot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'HU08-NUEVO', 'fecha_vencimiento' => today()->addDays(10)->toDateString()]);
        DB::table('existencias')->insert(['lote_id' => $newLot, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 6]);
        app(AutorizacionControladosService::class)->autorizar($id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('existencias', ['lote_id' => $oldLot, 'cantidad' => 10]);
        $this->assertDatabaseHas('existencias', ['lote_id' => $newLot, 'cantidad' => 3]);
        $this->assertDatabaseHas('dispensacion_detalle', ['dispensacion_id' => $id, 'lote_id' => $newLot, 'cantidad' => 3]);
        $this->assertDatabaseHas('libro_controlados', ['producto_id' => $product, 'lote_id' => $newLot, 'saldo_resultante' => 13]);
    }
}
