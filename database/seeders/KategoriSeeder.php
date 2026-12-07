<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'kode_kategori' => 'CAM',
                'nama_kategori' => 'Kamera & Lensa',
                'kode_warna' => '#2563EB',
                'last_sequence' => 0,
            ],
            [
                'kode_kategori' => 'AUD',
                'nama_kategori' => 'Audio & Sound System',
                'kode_warna' => '#16A34A',
                'last_sequence' => 0,
            ],
            [
                'kode_kategori' => 'TLS',
                'nama_kategori' => 'Perkakas & Mesin',
                'kode_warna' => '#EA580C',
                'last_sequence' => 0,
            ],
            [
                'kode_kategori' => 'OUT',
                'nama_kategori' => 'Perlengkapan Outdoor',
                'kode_warna' => '#9333EA',
                'last_sequence' => 0,
            ],
            [
                'kode_kategori' => 'IT',
                'nama_kategori' => 'Laptop & Jaringan',
                'kode_warna' => '#0284C7',
                'last_sequence' => 0,
            ],
        ];

        foreach ($categories as $category) {
            Kategori::query()->firstOrCreate(
                ['kode_kategori' => $category['kode_kategori']],
                $category,
            );
        }
    }
}
