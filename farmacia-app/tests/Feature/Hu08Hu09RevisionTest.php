<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AutorizacionControladosService;
use App\Services\DispensacionService;
use Database\Seeders\DemoMostradorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Hu08Hu09RevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_respaldo_configurado_en_s3_se_consulta_y_autoriza_sin_exponerlo_publicamente(): void
    {
        config(['dispensacion.disco_respaldos' => 's3']);
        Storage::fake('s3');
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $datos = $this->datos();
        DB::table('recetas')->where('id', $datos['receta_id'])->update(['tipo' => 'RETENCION']);
        $datos['tercero']['documento'] = UploadedFile::fake()->createWithContent('respaldo.pdf', '%PDF-1.4 prueba');
        $this->actingAs($tecnico)->post('/mostrador', $datos)->assertSessionHasNoErrors()->assertRedirect();
        $tercero = DB::table('terceros_retiro')->first();
        $this->assertSame('s3', $tercero->documento_disco);
        Storage::disk('s3')->assertExists($tercero->documento_ruta);
        $this->get('/mostrador/'.$tercero->dispensacion_id.'/documento-tercero')->assertOk();
        $vendedor = User::factory()->create(['role' => UserRole::Vendedor]);
        $this->actingAs($vendedor)->get('/mostrador/'.$tercero->dispensacion_id.'/documento-tercero')->assertForbidden();
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        app(AutorizacionControladosService::class)->autorizar($tercero->dispensacion_id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('dispensaciones', ['id' => $tercero->dispensacion_id, 'estado' => 'CONFIRMADA']);
    }

    public function test_respaldo_en_s3_se_elimina_si_la_dispensacion_falla(): void
    {
        config(['dispensacion.disco_respaldos' => 's3']);
        Storage::fake('s3');
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $datos = $this->datos();
        $datos['receta_id'] = 999999;
        $datos['tercero']['documento'] = UploadedFile::fake()->createWithContent('respaldo.pdf', '%PDF-1.4 prueba');
        $this->actingAs($tecnico)->post('/mostrador', $datos)->assertSessionHasErrors();
        $this->assertSame([], Storage::disk('s3')->allFiles('terceros-respaldos'));
        $this->assertDatabaseCount('terceros_retiro', 0);
    }

    private function datos(): array
    {
        $this->seed(DemoMostradorSeeder::class);
        $paciente = DB::table('pacientes')->where('rut', '12345678-5')->value('id');

        return [
            'solicitud_id' => (string) Str::uuid(),
            'paciente_id' => $paciente,
            'receta_id' => DB::table('recetas')->where('paciente_id', $paciente)->value('id'),
            'establecimiento_id' => DB::table('establecimientos')->where('codigo', 'DEMO-HU07')->value('id'),
            'lineas' => [['producto_id' => DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->value('id'), 'programa_id' => DB::table('programas_salud')->where('codigo', 'GES')->value('id'), 'cantidad' => 2]],
            'tercero' => ['rut' => '11.111.111-1', 'nombre' => 'Persona de prueba', 'relacion' => 'Familiar'],
        ];
    }

    public function test_revision_programada_detecta_descuadre_sin_repetir_alertas_y_conserva_el_aviso(): void
    {
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico]);
        $datos = $this->datos();
        $producto = $datos['lineas'][0]['producto_id'];
        $lote = DB::table('lotes')->where('producto_id', $producto)->value('id');
        DB::table('productos')->where('id', $producto)->update(['controlado' => true]);
        DB::table('libro_controlados')->insert(['tipo' => 'SALIDA', 'producto_id' => $producto, 'lote_id' => $lote, 'qf_usuario_id' => $qf->id, 'cantidad' => 1, 'saldo_resultante' => 8, 'fecha_hora' => now()]);

        $this->artisan('controlados:revisar-descuadres')->assertSuccessful();
        $this->artisan('controlados:revisar-descuadres')->assertSuccessful();
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'DESCUADRE_LIBRO')->where('producto_id', $producto)->where('estado', 'ACTIVA')->count());
        DB::table('existencias')->where('lote_id', $lote)->update(['cantidad' => 8]);
        $this->artisan('controlados:revisar-descuadres')->assertSuccessful();
        $this->assertDatabaseHas('alertas', ['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $producto, 'estado' => 'ACTIVA']);
    }

    public function test_tercero_de_retencion_requiere_pdf_o_png_y_permite_consultar_su_respaldo(): void
    {
        Storage::fake('local');
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $vendedor = User::factory()->create(['role' => UserRole::Vendedor]);
        $datos = $this->datos();
        DB::table('recetas')->where('id', $datos['receta_id'])->update(['tipo' => 'RETENCION']);
        $this->actingAs($tecnico)->from('/mostrador')->post('/mostrador', $datos)->assertSessionHasErrors('tercero.documento');
        $datos['tercero']['documento'] = UploadedFile::fake()->create('invalido.txt', 10, 'text/plain');
        $this->post('/mostrador', $datos)->assertSessionHasErrors('tercero.documento');
        $datos['tercero']['documento'] = UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf');
        $this->post('/mostrador', $datos)->assertSessionHasErrors('tercero.documento');
        $datos['tercero']['documento'] = UploadedFile::fake()->createWithContent('respaldo.pdf', '%PDF-1.4 prueba');
        $this->post('/mostrador', $datos)->assertSessionHasNoErrors()->assertRedirect();
        $tercero = DB::table('terceros_retiro')->first();
        $this->assertNotNull($tercero);
        Storage::disk('local')->assertExists($tercero->documento_ruta);
        $this->assertDatabaseHas('dispensaciones', ['id' => $tercero->dispensacion_id, 'estado' => 'PENDIENTE_AUTORIZACION']);
        $this->get('/entregas-terceros')->assertOk()->assertSee('Persona de prueba');
        $this->get('/mostrador/'.$tercero->dispensacion_id)->assertOk()->assertSee('Familiar')->assertSee('Descargar documento de respaldo');
        $this->get('/mostrador/'.$tercero->dispensacion_id.'/documento-tercero')->assertOk();
        $qf = User::factory()->create(['role' => UserRole::QuimicoFarmaceutico, 'password' => 'clave-prueba-segura']);
        app(AutorizacionControladosService::class)->autorizar($tercero->dispensacion_id, $qf, 'clave-prueba-segura');
        $this->assertDatabaseHas('dispensaciones', ['id' => $tercero->dispensacion_id, 'estado' => 'CONFIRMADA', 'qf_autoriza_id' => $qf->id]);
        $this->get('/entregas-terceros')->assertOk()->assertSee('Entrega confirmada');
        $this->actingAs($vendedor)->get('/mostrador/'.$tercero->dispensacion_id.'/documento-tercero')->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'authorization.denied', 'actor_user_id' => $vendedor->id, 'entidad_id' => $tercero->dispensacion_id]);
    }

    public function test_registro_de_tercero_denegado_se_audita(): void
    {
        $vendedor = User::factory()->create(['role' => UserRole::Vendedor]);
        $datos = $this->datos();
        $this->actingAs($vendedor)->post('/mostrador', $datos)->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['event_key' => 'authorization.denied', 'actor_user_id' => $vendedor->id, 'path' => 'mostrador']);
        $this->assertDatabaseCount('terceros_retiro', 0);
    }

    public function test_tercero_requiere_datos_no_vacios_incluso_desde_el_servicio(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $datos = $this->datos();
        $datos['tercero']['nombre'] = '   ';
        try {
            app(DispensacionService::class)->registrar($datos, $tecnico);
            $this->fail('No debe aceptar un nombre vacío.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tercero.nombre', $exception->errors());
        }
        $this->assertDatabaseCount('terceros_retiro', 0);
    }

    public function test_tercero_puede_adjuntar_png_y_receta_estandar_no_exige_adjunto(): void
    {
        Storage::fake('local');
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $datos = $this->datos();
        $this->actingAs($tecnico)->post('/mostrador', $datos)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('terceros_retiro', ['nombre' => 'Persona de prueba', 'documento_ruta' => null]);

        DB::table('recetas')->where('id', $datos['receta_id'])->update(['tipo' => 'RETENCION']);
        $datos['solicitud_id'] = (string) Str::uuid();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/2K0AAAAASUVORK5CYII=');
        $datos['tercero']['documento'] = UploadedFile::fake()->createWithContent('respaldo.png', $png);
        $this->post('/mostrador', $datos)->assertSessionHasNoErrors()->assertRedirect();
        $respaldo = DB::table('terceros_retiro')->whereNotNull('documento_ruta')->value('documento_ruta');
        $this->assertNotNull($respaldo);
        Storage::disk('local')->assertExists($respaldo);
    }
}
