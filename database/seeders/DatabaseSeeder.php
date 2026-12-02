<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Settings Awal
        Setting::set('store_name', 'Maelani Collection');
        Setting::set('store_tagline', 'Koleksi pilihan, tampil anggun setiap hari');
        Setting::set('whatsapp_number', '081249781394');
        Setting::set('bank_info', 'Informasi rekening dapat dikonfirmasi melalui admin Maelani Collection.');
        Setting::set('address', 'Indonesia');

        // 2. Akun Admin
        User::updateOrCreate(
            ['email' => 'admin@maelani.local'],
            [
                'name' => 'Admin Maelani',
                'password' => Hash::make('password'),
                'phone' => '081249781394',
                'address' => 'Maelani Collection',
                'address_detail' => 'Lt. 2 Office Park',
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]
        );

        // 3. Akun Pelanggan dan Mitra untuk uji coba lokal
        $buyers = [
            [
                'name' => 'Siti Mitra',
                'email' => 'mitra@maelani.local',
                'phone' => '081299990001',
                'address' => 'Jl. Mawar No. 12, Bandung',
                'role' => User::ROLE_MITRA,
            ],
            [
                'name' => 'Rina Pelanggan',
                'email' => 'reseller@maelani.local',
                'phone' => '081299990002',
                'address' => 'Jl. Melati No. 8, Surabaya',
                'role' => User::ROLE_PELANGGAN,
            ],
            [
                'name' => 'Dewi Pelanggan',
                'email' => 'subagen@maelani.local',
                'phone' => '081299990003',
                'address' => 'Jl. Cempaka No. 22, Semarang',
                'role' => User::ROLE_PELANGGAN,
            ],
            [
                'name' => 'Aisyah Pelanggan',
                'email' => 'agen@maelani.local',
                'phone' => '081299990004',
                'address' => 'Jl. Kenanga No. 5, Yogyakarta',
                'role' => User::ROLE_PELANGGAN,
            ],
        ];

        foreach ($buyers as $buyer) {
            User::updateOrCreate(
                ['email' => $buyer['email']],
                array_merge($buyer, [
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ])
            );
        }

        // 4. Kategori Busana Muslim
        $categoriesData = [
            [
                'name' => 'Kerudung',
                'slug' => 'kerudung',
                'description' => 'Pashmina, segiempat, bergo, dan hijab instan premium berbahan lembut dan jatuh.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Atasan',
                'slug' => 'atasan',
                'description' => 'Tunik, blouse, kemeja muslimah, dan outer modern yang sopan dan stylish.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Couple',
                'slug' => 'couple',
                'description' => 'Busana sarimbit keluarga dan couple romantis untuk hari raya dan acara spesial.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Gamis & Dress',
                'slug' => 'gamis-dress',
                'description' => 'Gamis syari, abaya arabian, dan dress pesta anggun dengan sentuhan bordir mewah.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Mukena',
                'slug' => 'mukena',
                'description' => 'Mukena travel, silk premium, dan katun mikro adem untuk kenyamanan ibadah.',
                'sort_order' => 5,
            ],
            [
                'name' => 'Aksesoris',
                'slug' => 'aksesoris',
                'description' => 'Aksesoris pilihan Maelani Collection.',
                'sort_order' => 6,
            ],
        ];

        foreach ($categoriesData as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
