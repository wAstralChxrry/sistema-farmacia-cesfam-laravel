<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoProgramasSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Los datos ficticios solo se pueden crear en desarrollo o pruebas.');
        }

        $producto = DB::table('productos')->where('codigo_barras', 'DEMO-HU07')->value('id');
        if (! $producto || ! DB::table('establecimientos')->where('codigo', 'DEMO-HU07')->exists()) {
            throw new \RuntimeException('Primero carga DemoMostradorSeeder para crear el producto y establecimiento de muestra.');
        }

        $muestras = [
            ['rut' => '90000101-0', 'nombre' => 'Paciente AUGE de muestra', 'codigo' => 'AUGE', 'receta' => 'DEMO-AUGE'],
            ['rut' => '90000102-9', 'nombre' => 'Paciente crónico de muestra', 'codigo' => 'CRONICO', 'receta' => 'DEMO-CRONICO'],
        ];

        DB::transaction(function () use ($muestras, $producto): void {
            foreach ($muestras as $muestra) {
                if (DB::table('pacientes')->where('rut', $muestra['rut'])->exists() || DB::table('recetas')->where('numero', $muestra['receta'])->exists()) {
                    throw new \RuntimeException('Una muestra ya existe; no se modificaron pacientes ni recetas existentes.');
                }
            }
            foreach ($muestras as $muestra) {
                $programa = DB::table('programas_salud')->where('codigo', $muestra['codigo'])->value('id')
                    ?? DB::table('programas_salud')->insertGetId(['codigo' => $muestra['codigo'], 'nombre' => $muestra['codigo']]);
                $paciente = DB::table('pacientes')->insertGetId(['rut' => $muestra['rut'], 'nombre' => $muestra['nombre'], 'telefono' => '000000000']);
                DB::table('cuotas_paciente')->insert(['paciente_id' => $paciente, 'programa_id' => $programa, 'producto_id' => $producto, 'cantidad_mensual' => 10, 'cantidad_usada' => 0, 'periodo' => now()->format('Y-m')]);
                $receta = DB::table('recetas')->insertGetId(['numero' => $muestra['receta'], 'paciente_id' => $paciente, 'prescriptor' => 'Profesional de muestra', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDays(90)->toDateString()]);
                DB::table('receta_productos')->insert(['receta_id' => $receta, 'producto_id' => $producto]);
            }
        });

        $this->command?->info('Muestras ficticias AUGE y crónico creadas.');
    }
}
