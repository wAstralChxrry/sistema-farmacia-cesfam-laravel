<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CarrosSeparadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_tecnico_controla_insumos_por_carro_y_se_generan_alertas(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Prueba carros']);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'CARR-TEST', 'nombre' => 'Centro']);
        $productos = [];
        foreach (['Insumo de paro', 'Insumo de tratamiento'] as $numero => $nombre) {
            $productos[] = $producto = DB::table('productos')->insertGetId(['nombre' => $nombre, 'codigo_barras' => 'CARR-'.$numero, 'categoria_id' => $categoria, 'stock_minimo' => 0, 'controlado' => false]);
            $lote = DB::table('lotes')->insertGetId(['producto_id' => $producto, 'numero_lote' => 'L'.$numero, 'fecha_vencimiento' => today()->addDays(10)->toDateString()]);
            DB::table('existencias')->insert(['lote_id' => $lote, 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 2]);
        }
        $datos = ['solicitud_id' => (string) Str::uuid(), 'producto_id' => $productos[0], 'establecimiento_id' => $site, 'ubicacion' => 'BODEGA', 'cantidad' => 1, 'cantidad_minima' => 2, 'tipo_carro' => 'PARO'];
        $this->actingAs($tecnico)->post('/carro-paro/insumos', $datos)->assertSessionHasNoErrors();
        $this->post('/carro-paro/insumos', [...$datos, 'solicitud_id' => (string) Str::uuid(), 'producto_id' => $productos[1], 'tipo_carro' => 'TRATAMIENTO'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('insumos_carro_paro', ['nombre' => 'Insumo de tratamiento', 'tipo_carro' => 'TRATAMIENTO']);
        $this->assertDatabaseCount('alertas', 4);
        $this->get('/carro-paro?carro=TRATAMIENTO')->assertOk()->assertViewHas('insumos', fn ($insumos) => $insumos->count() === 1 && $insumos->first()->nombre === 'Insumo de tratamiento');
        $this->get('/carro-paro?carro=PARO')->assertOk()->assertViewHas('insumos', fn ($insumos) => $insumos->count() === 1 && $insumos->first()->nombre === 'Insumo de paro');
        $this->post('/carro-paro/insumos', [...$datos, 'tipo_carro' => 'OTRO'])->assertSessionHasErrors('tipo_carro');
    }
}
