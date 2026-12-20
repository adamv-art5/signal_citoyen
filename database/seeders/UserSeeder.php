<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');

        $citoyen = User::create([
            'name' => 'Citoyen Test',
            'email' => 'citoyen@test.com',
            'password' => bcrypt('password'),
        ]);
        $citoyen->assignRole('citoyen');
    }
}