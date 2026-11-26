<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockCriticoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConsumoCarroReposicionTest extends TestCase
{
    use RefreshDatabase;

    public function test_consumo_incluye_salida_a_carro_sin_contar_traspasos_internos(): void
    {
        $user = User::factory()->create();
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Consumo carro']);
        $producto = DB::table('productos')->insertGetId(['categoria_id' => $categoria, 'nombre' => 'Insumo prueba', 'codigo_barras' => 'CONSUMO-CARRO', 'stock_minimo' => 0]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'CONSUMO-CARRO', 'nombre' => 'Centro']);
        $lot = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L1', 'fecha_vencimiento' => today()->addMonth()]);
        DB::table('existencias')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 0]);
        foreach ([['carro_salida', 3, now()], ['dispensacion_salida', 2, now()], ['traspaso_salida', 30, now()], ['traspaso_entrada', 30, now()], ['carro_salida', 100, now()->subDays(31)]] as [$tipo, $cantidad, $fecha]) {
            DB::table('movimientos_stock')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'user_id' => $user->id, 'tipo' => $tipo, 'cantidad' => $cantidad, 'created_at' => $fecha]);
        }
        $resultado = collect(app(StockCriticoService::class)->evaluar($site))->firstWhere('producto_id', $producto);
        $this->assertSame(5, $resultado['consumo']);
        $this->assertSame(5, $resultado['sugerido']);
    }
}
