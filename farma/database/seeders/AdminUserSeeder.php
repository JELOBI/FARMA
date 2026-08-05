<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\User::updateOrCreate(
            ['email' => 'admin@farma.ba'],
            ['name' => 'Administrator', 'password' => bcrypt('admin123'), 'role' => 'admin']
        );
        \App\Models\User::updateOrCreate(
            ['email' => 'farmer@farma.ba'],
            ['name' => 'Farmer', 'password' => bcrypt('farmer123'), 'role' => 'farmer']
        );
        \App\Models\User::updateOrCreate(
            ['email' => 'worker@farma.ba'],
            ['name' => 'Radnik', 'password' => bcrypt('worker123'), 'role' => 'worker']
        );
    }
}
