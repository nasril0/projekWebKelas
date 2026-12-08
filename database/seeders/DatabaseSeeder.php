<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal: satu akun demo untuk mencoba fitur.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@tugasweb.test'],
            [
                'name' => 'Demo Mahasiswa',
                'password' => Hash::make('password123'),
            ],
        );
    }
}
