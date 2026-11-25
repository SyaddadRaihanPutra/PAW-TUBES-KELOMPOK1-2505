<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoleUserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'admin' => ['Admin', 'Admin Batik Bimi'],
            'keuangan' => ['Keuangan', 'Staf Keuangan'],
            'gudang' => ['Gudang', 'Staf Gudang'],
            'marketing' => ['Marketing', 'Staf Marketing'],
        ];

        foreach ($roles as $name => [$label, $userName]) {
            $role = Role::updateOrCreate(['name' => $name], ['label' => $label]);
            User::updateOrCreate(
                ['email' => "{$name}@batikbimi.test"],
                ['name' => $userName, 'password' => 'password', 'role_id' => $role->id, 'is_active' => true]
            );
        }
    }
}
