<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::where('nombre', 'SUPER ADMIN')->first();

        User::updateOrCreate(
            ['email' => 'superadmin@hotel.com'],
            [
                'name' => 'Super Admin',
                'password' => '12345678',
                'role_id' => $superAdminRole?->id,
                'estado' => 1,
            ]
        );
    }
}