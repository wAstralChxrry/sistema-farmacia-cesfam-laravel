<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\ChileanRut;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $rut = (string) env('CESFAM_ADMIN_RUT');
        $password = (string) env('CESFAM_ADMIN_PASSWORD');
        $phone = (string) env('CESFAM_ADMIN_PHONE');

        if ($rut === '' || $password === '' || $phone === '') {
            $this->command?->warn('Configura CESFAM_ADMIN_RUT, CESFAM_ADMIN_PASSWORD y CESFAM_ADMIN_PHONE en .env para crear el primer administrador.');

            return;
        }

        $normalizedRut = ChileanRut::normalize($rut);

        if (! ChileanRut::isValid($normalizedRut)) {
            throw new \InvalidArgumentException('CESFAM_ADMIN_RUT debe contener un RUT chileno válido.');
        }

        User::query()->firstOrCreate(
            ['rut' => $normalizedRut],
            [
                'name' => (string) env('CESFAM_ADMIN_NAME', 'Administrador local'),
                'phone' => $phone,
                'role' => UserRole::Administrador,
                'is_active' => true,
                'password' => $password,
            ],
        );
    }
}
