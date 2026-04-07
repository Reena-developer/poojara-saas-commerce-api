<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Super Admin',
                'password' => bcrypt('Admin@1234'),
                'role'     => Role::ADMIN->value,
            ]
        );

        $admin->syncRoles([Role::ADMIN->value]);

        $this->command->info('Admin seeded: admin@example.com / Admin@1234');
    }
}