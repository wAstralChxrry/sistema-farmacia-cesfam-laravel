<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ComprobanteSimuladoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Hu07ComprobanteSimuladoTest extends TestCase
{
    use RefreshDatabase;

    private function entrega(string $estado, User $actor, string $tipoReceta = 'ESTANDAR'): int
    {
        $patient = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente ficticio', 'telefono' => '12345678']);
        $recipe = DB::table('recetas')->insertGetId(['paciente_id' => $patient, 'numero' => 'R1', 'prescriptor' => 'Prueba', 'tipo' => $tipoReceta, 'fecha_emision' => today(), 'vigente_hasta' => today()]);

        return DB::table('dispensaciones')->insertGetId(['paciente_id' => $patient, 'receta_id' => $recipe, 'usuario_id' => $actor->id, 'estado' => $estado, 'total' => 0, 'fecha_hora' => now()]);
    }

    public function test_emite_una_sola_vez_un_comprobante_de_simulacion(): void
    {
        $actor = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $id = $this->entrega('CONFIRMADA', $actor);
        $service = app(ComprobanteSimuladoService::class);
        $expected = 'SIM-'.str_pad((string) $id, 12, '0', STR_PAD_LEFT);
        $this->assertSame($expected, $service->emitir($id, $actor));
        $this->assertSame($expected, $service->emitir($id, $actor));
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'folio_simulado' => $expected, 'numero_comprobante' => null]);
        $this->assertSame(1, DB::table('audit_events')->where('event_key', 'comprobante.simulado_emitido')->count());
    }

    public function test_rechaza_entrega_pendiente_sin_guardar_folio(): void
    {
        $actor = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $id = $this->entrega('PENDIENTE_AUTORIZACION', $actor);
        try {
            app(ComprobanteSimuladoService::class)->emitir($id, $actor);
            $this->fail('Se emitió para una entrega pendiente.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dispensacion', $e->errors());
        }
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'numero_comprobante' => null]);
        $this->assertSame(0, DB::table('audit_events')->where('event_key', 'comprobante.simulado_emitido')->count());
    }

    public function test_vendedor_no_emite_comprobante_de_receta_de_retencion(): void
    {
        $actor = User::factory()->create(['role' => UserRole::Vendedor]);
        $id = $this->entrega('CONFIRMADA', $actor, 'RETENCION');
        try {
            app(ComprobanteSimuladoService::class)->emitir($id, $actor);
            $this->fail('Se permitió el comprobante de retención.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'numero_comprobante' => null]);
    }

    public function test_no_se_sustituye_un_folio_electronico_existente(): void
    {
        $actor = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $id = $this->entrega('CONFIRMADA', $actor);
        DB::table('dispensaciones')->where('id', $id)->update(['numero_comprobante' => 'REAL-123']);
        try {
            app(ComprobanteSimuladoService::class)->emitir($id, $actor);
            $this->fail('Se emitió un comprobante simulado sobre uno electrónico.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('dispensacion', $exception->errors());
        }
        $this->assertDatabaseHas('dispensaciones', ['id' => $id, 'numero_comprobante' => 'REAL-123', 'folio_simulado' => null]);
    }
}
