<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoMostradorSeeder extends Seeder
{
    /** Crea una muestra optativa sin alterar registros existentes. */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Los datos de muestra solo están disponibles en desarrollo o pruebas.');
        }
        $userId = DB::table('users')->where('is_active', true)->orderBy('id')->value('id');
        if (! $userId) {
            $this->command?->error('Crea un usuario activo antes de cargar la muestra.');

            return;
        }
        if (DB::table('pacientes')->where('rut', '12345678-5')->exists()
            || DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->exists()
            || DB::table('productos')->where('sku', 'SKU-DEMO-HU07')->exists()
            || DB::table('establecimientos')->where('codigo', 'DEMO-HU07')->exists()
            || DB::table('categorias')->where('nombre', 'Muestra HU-07')->exists()
            || DB::table('recetas')->where('numero', 'DEMO-HU07')->exists()) {
            $this->command?->warn('La muestra coincide con datos existentes; no se realizó ningún cambio.');

            return;
        }
        DB::transaction(function () use ($userId): void {
            $category = DB::table('categorias')->insertGetId(['nombre' => 'Muestra HU-07', 'created_at' => now(), 'updated_at' => now()]);
            $product = DB::table('productos')->insertGetId(['nombre' => 'Medicamento de muestra', 'codigo_barras' => 'DEMO-HU07', 'sku' => 'SKU-DEMO-HU07', 'categoria_id' => $category, 'stock_minimo' => 0, 'controlado' => false, 'created_at' => now(), 'updated_at' => now()]);
            $site = DB::table('establecimientos')->insertGetId(['codigo' => 'DEMO-HU07', 'nombre' => 'Centro de muestra', 'created_at' => now(), 'updated_at' => now()]);
            $patient = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente de muestra', 'telefono' => '000000000']);
            $program = DB::table('programas_salud')->where('codigo', 'GES')->value('id') ?? DB::table('programas_salud')->insertGetId(['codigo' => 'GES', 'nombre' => 'GES']);
            DB::table('cuotas_paciente')->insert(['paciente_id' => $patient, 'programa_id' => $program, 'producto_id' => $product, 'cantidad_mensual' => 10, 'cantidad_usada' => 0, 'periodo' => now()->format('Y-m')]);
            $recipe = DB::table('recetas')->insertGetId(['numero' => 'DEMO-HU07', 'paciente_id' => $patient, 'prescriptor' => 'Profesional de muestra', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDays(90)->toDateString()]);
            DB::table('receta_productos')->insert(['receta_id' => $recipe, 'producto_id' => $product]);
            $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'DEMO-HU07', 'fecha_vencimiento' => today()->addDays(180)->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('existencias')->insert(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 10, 'created_at' => now(), 'updated_at' => now()]);
            $movement = DB::table('movimientos_stock')->insertGetId(['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA', 'cantidad' => 10, 'user_id' => $userId, 'tipo' => 'registro_inicial', 'created_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('stock.initial_registered', details: ['origen' => 'muestra_hu07'], actor: User::findOrFail($userId), entity: 'movimientos_stock', entityId: $movement);
        });
        $this->command?->info('Muestra creada. Busca el RUT 12.345.678-5 en Mostrador.');
    }
}
