<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoEscenariosSeeder extends Seeder
{
    /** Crea escenarios ficticios independientes sin modificar datos previos. */
    public function run(): void
    {
        if (! app()->environment('local', 'testing') && getenv('CESFAM_DEMO_ESCENARIOS_UNA_VEZ') !== '1') {
            throw new \RuntimeException('Los escenarios ficticios requieren autorización explícita para esta ejecución fuera de desarrollo o pruebas.');
        }

        $user = User::query()->where('is_active', true)->orderBy('id')->first();
        if (! $user) {
            $this->command?->error('Crea un usuario activo antes de cargar los escenarios.');

            return;
        }

        $created = DB::transaction(function () use ($user): bool {
            if (DB::table('categorias')->where('nombre', 'Escenarios ficticios')->exists()
                || DB::table('establecimientos')->where('codigo', 'DEMO-ESCENARIOS')->exists()
                || DB::table('productos')->whereIn('codigo_barras', ['DEMO-ESC-A', 'DEMO-ESC-B'])->orWhereIn('sku', ['SKU-ESC-A', 'SKU-ESC-B'])->exists()
                || DB::table('pacientes')->whereIn('rut', ['90000103-7', '90000104-5'])->exists()
                || DB::table('recetas')->whereIn('numero', ['DEMO-ESC-A', 'DEMO-ESC-B'])->exists()) {
                $this->command?->warn('Los escenarios coinciden con datos existentes; no se realizó ningún cambio.');

                return false;
            }

            $category = DB::table('categorias')->insertGetId(['nombre' => 'Escenarios ficticios', 'created_at' => now(), 'updated_at' => now()]);
            $site = DB::table('establecimientos')->insertGetId(['codigo' => 'DEMO-ESCENARIOS', 'nombre' => 'Centro ficticio de escenarios', 'created_at' => now(), 'updated_at' => now()]);
            $program = DB::table('programas_salud')->where('codigo', 'GES')->value('id') ?? DB::table('programas_salud')->insertGetId(['codigo' => 'GES', 'nombre' => 'GES']);

            $samples = [
                ['codigo' => 'A', 'nombre' => 'Producto ficticio A', 'rut' => '90000103-7', 'paciente' => 'Paciente ficticio A', 'lotes' => [['VENCIDO', -10, 4], ['PROXIMO', 10, 6], ['VIGENTE', 100, 9]]],
                ['codigo' => 'B', 'nombre' => 'Producto ficticio B', 'rut' => '90000104-5', 'paciente' => 'Paciente ficticio B', 'lotes' => [['VIGENTE', 60, 10]]],
            ];

            foreach ($samples as $sample) {
                $product = DB::table('productos')->insertGetId(['nombre' => $sample['nombre'], 'codigo_barras' => 'DEMO-ESC-'.$sample['codigo'], 'sku' => 'SKU-ESC-'.$sample['codigo'], 'categoria_id' => $category, 'stock_minimo' => 0, 'controlado' => false, 'created_at' => now(), 'updated_at' => now()]);
                $patient = DB::table('pacientes')->insertGetId(['rut' => $sample['rut'], 'nombre' => $sample['paciente'], 'telefono' => '000000000']);
                DB::table('cuotas_paciente')->insert(['paciente_id' => $patient, 'programa_id' => $program, 'producto_id' => $product, 'cantidad_mensual' => 20, 'cantidad_usada' => 0, 'periodo' => now()->format('Y-m')]);
                $recipe = DB::table('recetas')->insertGetId(['numero' => 'DEMO-ESC-'.$sample['codigo'], 'paciente_id' => $patient, 'prescriptor' => 'Profesional ficticio', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDays(90)->toDateString()]);
                DB::table('receta_productos')->insert(['receta_id' => $recipe, 'producto_id' => $product]);

                foreach ($sample['lotes'] as [$name, $days, $quantity]) {
                    $lot = DB::table('lotes')->insertGetId(['producto_id' => $product, 'numero_lote' => 'DEMO-'.$sample['codigo'].'-'.$name, 'fecha_vencimiento' => today()->addDays($days)->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
                    $key = ['lote_id' => $lot, 'establecimiento_id' => $site, 'ubicacion' => 'VITRINA'];
                    DB::table('existencias')->insert([...$key, 'cantidad' => $quantity, 'created_at' => now(), 'updated_at' => now()]);
                    $movement = DB::table('movimientos_stock')->insertGetId([...$key, 'cantidad' => $quantity, 'user_id' => $user->id, 'tipo' => 'registro_inicial', 'created_at' => now(), 'updated_at' => now()]);
                    app(AuditLogger::class)->record('stock.initial_registered', details: ['origen' => 'escenarios_ficticios'], actor: $user, entity: 'movimientos_stock', entityId: $movement);
                }
            }

            return true;
        });

        if ($created) {
            $this->command?->info('Revisa los escenarios de ejemplo en inventario y mostrador.');
        }
    }
}
