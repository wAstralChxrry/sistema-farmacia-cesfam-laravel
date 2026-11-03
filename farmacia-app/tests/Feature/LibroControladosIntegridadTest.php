<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LibroControladosIntegridadTest extends TestCase
{
    use RefreshDatabase;

    public function test_libro_permite_inserciones_y_correcciones_pero_no_actualizar_ni_borrar(): void
    {
        $user = User::factory()->create();
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Categoría ficticia']);
        $product = DB::table('productos')->insertGetId([
            'categoria_id' => $category, 'codigo_barras' => 'TEST-001', 'nombre' => 'Medicamento ficticio', 'stock_minimo' => 0,
        ]);
        $lot = DB::table('lotes')->insertGetId([
            'producto_id' => $product, 'numero_lote' => 'LOTE-1', 'fecha_vencimiento' => '2030-01-01',
        ]);
        $entry = [
            'tipo' => 'SALIDA', 'producto_id' => $product, 'lote_id' => $lot,
            'qf_usuario_id' => $user->id, 'cantidad' => 2, 'saldo_resultante' => 8, 'fecha_hora' => '2026-11-02 12:00:00',
        ];
        $entryId = DB::table('libro_controlados')->insertGetId($entry);
        $correctionId = DB::table('libro_controlados')->insertGetId([
            ...$entry, 'tipo' => 'CORRECCION', 'corrige_id' => $entryId, 'cantidad' => 1, 'saldo_resultante' => 9,
        ]);
        $this->assertDatabaseHas('libro_controlados', ['id' => $entryId, 'cantidad' => 2]);
        $this->assertDatabaseHas('libro_controlados', ['id' => $correctionId, 'tipo' => 'CORRECCION', 'corrige_id' => $entryId]);

        try {
            DB::table('libro_controlados')->where('id', $entryId)->update(['cantidad' => 99]);
            $this->fail('La base de datos permitió actualizar un registro del libro.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('solo permite inserciones', $exception->getMessage());
        }
        try {
            DB::table('libro_controlados')->where('id', $entryId)->delete();
            $this->fail('La base de datos permitió borrar un registro del libro.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('solo permite inserciones', $exception->getMessage());
        }
        $this->assertDatabaseHas('libro_controlados', ['id' => $entryId, 'cantidad' => 2]);
        $this->assertDatabaseCount('libro_controlados', 2);
    }

    public function test_tercero_y_linea_de_libro_son_unicos_por_dispensacion_y_detalle(): void
    {
        $user = User::factory()->create();
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Categoría ficticia']);
        $product = DB::table('productos')->insertGetId(['categoria_id' => $category, 'codigo_barras' => 'TEST-002', 'nombre' => 'Producto ficticio', 'stock_minimo' => 0]);
        $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'LOTE-2', 'fecha_vencimiento' => '2030-01-01']);
        $patient = DB::table('pacientes')->insertGetId(['rut' => '11111111-1', 'nombre' => 'Paciente ficticio', 'telefono' => '900000000']);
        $recipe = DB::table('recetas')->insertGetId(['numero' => 'REC-1', 'paciente_id' => $patient, 'prescriptor' => 'Profesional ficticio', 'tipo' => 'RETENCION', 'fecha_emision' => '2026-01-01', 'vigente_hasta' => '2026-12-31']);
        $dispensation = DB::table('dispensaciones')->insertGetId(['receta_id' => $recipe, 'paciente_id' => $patient, 'usuario_id' => $user->id, 'estado' => 'PENDIENTE', 'total' => 0, 'fecha_hora' => '2026-11-02 12:00:00']);
        $detail = DB::table('dispensacion_detalle')->insertGetId(['dispensacion_id' => $dispensation, 'lote_id' => $lot, 'cantidad' => 1, 'valor_unitario' => 0]);
        $third = ['dispensacion_id' => $dispensation, 'rut' => '22222222-2', 'nombre' => 'Persona ficticia', 'relacion' => 'Familiar'];
        DB::table('terceros_retiro')->insert($third);
        $entry = ['tipo' => 'SALIDA', 'producto_id' => $product, 'lote_id' => $lot, 'dispensacion_detalle_id' => $detail, 'qf_usuario_id' => $user->id, 'cantidad' => 1, 'saldo_resultante' => 9, 'fecha_hora' => '2026-11-02 12:00:00'];
        DB::table('libro_controlados')->insert($entry);

        foreach ([['terceros_retiro', $third], ['libro_controlados', $entry]] as [$table, $row]) {
            try {
                DB::table($table)->insert($row);
                $this->fail("La tabla {$table} permitió duplicar la relación única.");
            } catch (QueryException) {
                $this->assertDatabaseCount($table, 1);
            }
        }
    }
}
