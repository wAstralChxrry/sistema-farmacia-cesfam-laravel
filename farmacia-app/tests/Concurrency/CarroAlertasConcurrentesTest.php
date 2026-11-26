<?php

namespace Tests\Concurrency;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CarroParoService;
use Database\Seeders\DemoEscenariosSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Ejecutar únicamente contra la base MySQL descartable indicada. */
class CarroAlertasConcurrentesTest extends TestCase
{
    protected function setUp(): void
    {
        if (getenv('CESFAM_TEST_MYSQL_DESCARTABLE') !== '1' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || getenv('DB_DATABASE') !== 'cesfam_carro_pruebas') {
            $this->markTestSkipped('Requiere CESFAM_TEST_MYSQL_DESCARTABLE=1 y MySQL descartable local cesfam_carro_pruebas.');
        }

        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
    }

    public function test_alerta_usa_stock_confirmado_despues_de_abrir_snapshot_anterior(): void
    {
        $tecnicoA = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $tecnicoB = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $this->seed(DemoEscenariosSeeder::class);
        $producto = DB::table('productos')->where('codigo_barras', 'DEMO-ESC-A')->value('id');
        $site = DB::table('establecimientos')->where('codigo', 'DEMO-ESCENARIOS')->value('id');
        $data = ['tipo_carro' => 'PARO', 'producto_id' => $producto, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad_minima' => 7];
        config(['database.connections.carro_concurrente' => config('database.connections.mysql')]);
        DB::purge('carro_concurrente');

        DB::beginTransaction();
        try {
            // La primera lectura fija el snapshot de A antes del commit de B.
            DB::table('traspasos_carro')->where('solicitud_id', (string) Str::uuid())->exists();
            DB::setDefaultConnection('carro_concurrente');
            app(CarroParoService::class)->crear([...$data, 'solicitud_id' => (string) Str::uuid(), 'cantidad' => 6], $tecnicoB);
            DB::setDefaultConnection('mysql');
            app(CarroParoService::class)->crear([...$data, 'solicitud_id' => (string) Str::uuid(), 'cantidad' => 2], $tecnicoA);
            DB::commit();
        } finally {
            DB::setDefaultConnection('mysql');
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            DB::purge('carro_concurrente');
        }

        $this->assertSame(8, (int) DB::table('insumos_carro_paro')->where('producto_id', $producto)->sum('cantidad_actual'));
        $this->assertSame(0, DB::table('alertas')->where('tipo', 'CARRO_STOCK')->where('producto_id', $producto)->where('estado', 'ACTIVA')->count());
        $this->assertSame(1, DB::table('alertas')->where('tipo', 'CARRO_STOCK')->where('producto_id', $producto)->where('estado', 'SUPERADA')->count());
        $this->assertSame(8, (int) DB::table('movimientos_stock')->where('tipo', 'carro_salida')->sum('cantidad'));
    }
}
