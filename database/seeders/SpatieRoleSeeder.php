<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class SpatieRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'SUPER ADMIN',
            'ADMIN',
            'RECEPCIONISTA',
            'HUESPED',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        $user = User::where('email', 'superadmin@hotel.com')->first();

        if ($user) {
            $user->assignRole('SUPER ADMIN');
        }
    }
}