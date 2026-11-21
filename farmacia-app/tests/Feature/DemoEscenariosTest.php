<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InventarioService;
use Database\Seeders\DemoEscenariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoEscenariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_produccion_rechaza_la_carga_sin_autorizacion_temporal(): void
    {
        User::factory()->create();
        $previousEnv = $this->app['env'];
        $previousFlag = getenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ');
        try {
            $this->app['env'] = 'production';
            putenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ');
            try {
                app(DemoEscenariosSeeder::class)->run();
                $this->fail('La producción debe requerir una autorización temporal explícita.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('autorización explícita', $exception->getMessage());
            }
            $this->assertDatabaseMissing('establecimientos', ['codigo' => 'DEMO-ESCENARIOS']);
        } finally {
            $this->app['env'] = $previousEnv;
            $previousFlag === false ? putenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ') : putenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ='.$previousFlag);
        }
    }

    public function test_produccion_permite_escenarios_con_autorizacion_para_una_ejecucion(): void
    {
        User::factory()->create();
        $previousEnv = $this->app['env'];
        $previousFlag = getenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ');
        try {
            $this->app['env'] = 'production';
            putenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ=1');
            app(DemoEscenariosSeeder::class)->run();
            $this->assertDatabaseHas('establecimientos', ['codigo' => 'DEMO-ESCENARIOS']);
            $this->assertSame(2, DB::table('productos')->whereIn('codigo_barras', ['DEMO-ESC-A', 'DEMO-ESC-B'])->count());
        } finally {
            $this->app['env'] = $previousEnv;
            $previousFlag === false ? putenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ') : putenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ='.$previousFlag);
        }
    }

    public function test_escenarios_son_repetibles_y_tienen_trazabilidad_y_fefo(): void
    {
        User::factory()->create();
        $this->seed(DemoEscenariosSeeder::class);
        $this->seed(DemoEscenariosSeeder::class);

        $site = DB::table('establecimientos')->where('codigo', 'DEMO-ESCENARIOS')->value('id');
        $product = DB::table('productos')->where('codigo_barras', 'DEMO-ESC-A')->value('id');
        $this->assertNotNull($site);
        $this->assertNotNull($product);
        $this->assertSame(2, DB::table('productos')->whereIn('codigo_barras', ['DEMO-ESC-A', 'DEMO-ESC-B'])->count());
        $this->assertSame(2, DB::table('pacientes')->whereIn('rut', ['90000103-7', '90000104-5'])->count());
        $this->assertSame(4, DB::table('existencias')->where('establecimiento_id', $site)->count());
        $this->assertSame(4, DB::table('movimientos_stock')->where('establecimiento_id', $site)->where('tipo', 'registro_inicial')->count());
        $this->assertSame(4, DB::table('audit_events')->where('event_key', 'stock.initial_registered')->count());
        $this->assertSame('DEMO-A-PROXIMO', app(InventarioService::class)->proponerLote($product, $site, 'VITRINA')->numero_lote);
        $this->assertDatabaseHas('lotes', ['producto_id' => $product, 'numero_lote' => 'DEMO-A-VENCIDO', 'fecha_vencimiento' => today()->subDays(10)->toDateString()]);
    }

    public function test_una_colision_no_modifica_ningun_dato_existente(): void
    {
        User::factory()->create();
        DB::table('pacientes')->insert(['rut' => '90000104-5', 'nombre' => 'Existente', 'telefono' => '12345678']);
        $this->seed(DemoEscenariosSeeder::class);

        $this->assertDatabaseHas('pacientes', ['rut' => '90000104-5', 'nombre' => 'Existente']);
        $this->assertDatabaseMissing('pacientes', ['rut' => '90000103-7']);
        $this->assertDatabaseMissing('establecimientos', ['codigo' => 'DEMO-ESCENARIOS']);
    }
}
