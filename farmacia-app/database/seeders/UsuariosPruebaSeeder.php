<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuariosPruebaSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Las cuentas de prueba solo se pueden crear en desarrollo o pruebas.');
        }

        $cuentas = [
            ['90000001-4', 'Administrador de prueba', UserRole::Administrador, 'PruebaAdmin2026!'],
            ['90000002-2', 'Técnico de prueba', UserRole::TecnicoFarmacia, 'PruebaTecnico2026!'],
            ['90000003-0', 'Vendedor de prueba', UserRole::Vendedor, 'PruebaVendedor2026!'],
            ['90000004-9', 'Químico farmacéutico de prueba', UserRole::QuimicoFarmaceutico, 'PruebaQuimico2026!'],
            ['90000005-7', 'Segundo químico de prueba', UserRole::QuimicoFarmaceutico, 'PruebaQuimico22026!'],
        ];

        DB::transaction(function () use ($cuentas): void {
            foreach ($cuentas as [$rut, $nombre, $rol, $password]) {
                $existente = User::query()->where('rut', $rut)->first();
                if ($existente) {
                    if ($existente->name !== $nombre || $existente->role !== $rol || ! $existente->is_active || ! Hash::check($password, $existente->password)) {
                        throw new \RuntimeException("El RUT {$rut} ya pertenece a otra cuenta o fue modificado. No se cambió ninguna cuenta.");
                    }

                    continue;
                }

                User::query()->create(['rut' => $rut, 'name' => $nombre, 'phone' => '000000000', 'role' => $rol, 'is_active' => true, 'password' => $password]);
            }
        });

        $this->command?->info('Cuentas ficticias listas para desarrollo.');
    }
}
