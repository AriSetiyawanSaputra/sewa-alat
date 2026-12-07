<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator SewaAlat',
                'email' => 'admin@sewaalat.test',
                'nik_identitas' => '3171010101900001',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'no_hp' => '081200000001',
                'alamat' => 'Jl. Sudirman No. 10, Jakarta Pusat',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Petugas Gudang Utama',
                'email' => 'petugas@sewaalat.test',
                'nik_identitas' => '3171010202920002',
                'password' => Hash::make('password'),
                'role' => 'petugas',
                'no_hp' => '081200000002',
                'alamat' => 'Jl. Gatot Subroto No. 25, Jakarta Selatan',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'penyewa@sewaalat.test',
                'nik_identitas' => '3171010303950003',
                'password' => Hash::make('password'),
                'role' => 'penyewa',
                'no_hp' => '081200000003',
                'alamat' => 'Jl. Kemang Raya No. 88, Jakarta Selatan',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $userData) {
            User::query()->updateOrCreate(
                ['email' => $userData['email']],
                $userData,
            );
        }
    }
}
