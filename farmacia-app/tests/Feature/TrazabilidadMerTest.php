<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TrazabilidadMerTest extends TestCase
{
    use DatabaseMigrations;

    public function test_migracion_preserva_eventos_y_movimientos_sin_inventar_origenes(): void
    {
        $steps = DB::table('migrations')->where('migration', '>=', '2026_11_02_213437_add_trazabilidad_mer_to_audit_and_stock')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps, '--force' => true])->assertExitCode(0);
        $user = User::factory()->create(['email' => 'usuario-prueba@example.test']);
        $category = DB::table('categorias')->insertGetId(['nombre' => 'Categoría ficticia']);
        $product = DB::table('productos')->insertGetId(['categoria_id' => $category, 'nombre' => 'Producto ficticio', 'codigo_barras' => '098765', 'stock_minimo' => 0]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'CENTRO-X', 'nombre' => 'Centro ficticio']);
        $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'LOTE-X', 'fecha_vencimiento' => '2030-01-01']);
        $movement = DB::table('movimientos_stock')->insertGetId(['lote_id' => $lot, 'establecimiento_id' => $site, 'user_id' => $user->id, 'ubicacion' => 'BODEGA', 'tipo' => 'registro_inicial', 'cantidad' => 3]);
        $productEvent = DB::table('audit_events')->insertGetId(['event_key' => 'product.created', 'path' => 'productos', 'details' => json_encode(['product_id' => $product])]);
        $userEvent = DB::table('audit_events')->insertGetId(['event_key' => 'user.updated', 'path' => 'users', 'subject_user_id' => $user->id]);
        $unknown = DB::table('audit_events')->insertGetId(['event_key' => 'authorization.denied', 'path' => 'productos']);

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->assertDatabaseHas('audit_events', ['id' => $productEvent, 'entidad' => 'productos', 'entidad_id' => $product]);
        $this->assertDatabaseHas('audit_events', ['id' => $userEvent, 'entidad' => 'usuarios', 'entidad_id' => $user->id]);
        $this->assertDatabaseHas('audit_events', ['id' => $unknown, 'entidad' => null, 'entidad_id' => null]);
        $this->assertDatabaseHas('movimientos_stock', ['id' => $movement, 'cantidad' => 3, 'referencia_tipo' => null, 'referencia_id' => null]);
        $this->artisan('migrate:rollback', ['--step' => $steps, '--force' => true])->assertExitCode(0);
        $this->assertFalse(Schema::hasColumn('audit_events', 'entidad'));
        $this->assertDatabaseHas('audit_events', ['id' => $productEvent, 'event_key' => 'product.created']);
        $this->assertDatabaseHas('movimientos_stock', ['id' => $movement, 'cantidad' => 3]);
    }
}
