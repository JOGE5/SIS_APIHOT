<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['nombre' => 'SUPER ADMIN', 'descripcion' => 'Control total del sistema'],
            ['nombre' => 'ADMIN', 'descripcion' => 'Administración general del hotel'],
            ['nombre' => 'RECEPCIONISTA', 'descripcion' => 'Gestión de huéspedes y reservaciones'],
            ['nombre' => 'HUESPED', 'descripcion' => 'Usuario cliente del hotel'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['nombre' => $role['nombre']],
                [
                    'descripcion' => $role['descripcion'],
                    'estado' => 1,
                ]
            );
        }
    }
}