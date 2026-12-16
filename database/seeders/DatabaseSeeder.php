<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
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
        // Akun default untuk pengujian role Admin dan Pegawai (password: "password").
        User::factory()->admin()->create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@bps.go.id',
        ]);

        User::factory()->create([
            'name' => 'Pegawai Contoh',
            'username' => 'pegawai',
            'email' => 'pegawai@bps.go.id',
            'role' => UserRole::User,
        ]);
    }
}
