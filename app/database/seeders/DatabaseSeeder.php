<?php

namespace Database\Seeders;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('lelangsisa.demo_password') ?: Str::random(24);

        $seller = User::firstOrCreate(
            ['email' => 'penjual@lelangsisa.local'],
            [
                'name' => 'Toko Roti Lestari',
                'role' => User::ROLE_SELLER,
                'password' => Hash::make($password),
            ],
        );

        User::firstOrCreate(
            ['email' => 'pembeli@lelangsisa.local'],
            [
                'name' => 'Budi Pembeli',
                'role' => User::ROLE_BUYER,
                'password' => Hash::make($password),
            ],
        );

        $items = [
            [
                'title' => 'Paket 6 Croissant Butter Pagi',
                'description' => 'Sisa produksi pagi masih renyah, dikemas rapi dan layak konsumsi hingga besok pagi.',
                'category' => 'Bakery & Roti',
                'quantity' => '2 kotak (12 pcs)',
                'starting_price' => 25000,
                'min_increment' => 2500,
                'expires_at' => now()->addHours(18),
                'ends_at' => now()->addHours(4),
            ],
            [
                'title' => 'Bento Ayam Teriyaki Fresh',
                'description' => 'Stok makan siang berlebih dari dapur katering higienis, siap santap.',
                'category' => 'Makanan Siap Saji',
                'quantity' => '5 porsi',
                'starting_price' => 45000,
                'min_increment' => 5000,
                'expires_at' => now()->addHours(6),
                'ends_at' => now()->addHours(2),
            ],
            [
                'title' => 'Mix Sayur Organik Layak Masak',
                'description' => 'Tomat, wortel, dan selada segar dengan bentuk tidak seragam namun kualitas prima.',
                'category' => 'Bahan Segar',
                'quantity' => '3 kg',
                'starting_price' => 18000,
                'min_increment' => 2000,
                'expires_at' => now()->addDays(2),
                'ends_at' => now()->addHours(6),
            ],
            [
                'title' => 'Roti Tawar Gandum Sisa Display',
                'description' => 'Roti tawar gandum produksi hari ini yang belum terjual, disimpan di etalase tertutup.',
                'category' => 'Bakery & Roti',
                'quantity' => '4 bungkus',
                'starting_price' => 20000,
                'min_increment' => 2000,
                'expires_at' => now()->addHours(30),
                'ends_at' => now()->addHours(8),
            ],
            [
                'title' => 'Nasi Kotak Rendang Acara Kantor',
                'description' => 'Kelebihan pesanan acara kantor, dikemas tertutup dan belum dibuka.',
                'category' => 'Makanan Siap Saji',
                'quantity' => '10 kotak',
                'starting_price' => 80000,
                'min_increment' => 5000,
                'expires_at' => now()->addHours(8),
                'ends_at' => now()->addHours(3),
            ],
            [
                'title' => 'Buah Potong Segar Campur',
                'description' => 'Melon, semangka, dan pepaya potong dalam wadah tertutup, disimpan di kulkas.',
                'category' => 'Bahan Segar',
                'quantity' => '6 cup',
                'starting_price' => 30000,
                'min_increment' => 2000,
                'expires_at' => now()->addHours(12),
                'ends_at' => now()->addHours(5),
            ],
            [
                'title' => 'Jus Jeruk Peras Tanpa Gula',
                'description' => 'Jus jeruk peras pagi ini dalam botol tersegel, simpan dingin.',
                'category' => 'Minuman',
                'quantity' => '8 botol',
                'starting_price' => 35000,
                'min_increment' => 3000,
                'expires_at' => now()->addHours(20),
                'ends_at' => now()->addHours(6),
            ],
            [
                'title' => 'Susu Kurma Botol 250 ml',
                'description' => 'Stok berlebih dari produksi harian, tersegel dan disimpan di pendingin.',
                'category' => 'Minuman',
                'quantity' => '12 botol',
                'starting_price' => 48000,
                'min_increment' => 4000,
                'expires_at' => now()->addHours(36),
                'ends_at' => now()->addHours(12),
            ],
            [
                'title' => 'Kue Lapis dan Risoles Sisa Arisan',
                'description' => 'Kue basah dan risoles matang dari pesanan arisan, belum disentuh.',
                'category' => 'Snack & Kue',
                'quantity' => '2 tampah',
                'starting_price' => 40000,
                'min_increment' => 5000,
                'expires_at' => now()->addHours(10),
                'ends_at' => now()->addHours(4),
            ],
        ];

        foreach ($items as $item) {
            // Seeder aman dijalankan ulang: lelang baru dibuat hanya kalau
            // belum ada lelang aktif dengan judul yang sama.
            $masihAktif = Auction::query()->open()
                ->where('title', $item['title'])
                ->where('ends_at', '>', now())
                ->exists();

            if ($masihAktif) {
                continue;
            }

            Auction::create([
                ...$item,
                'seller_id' => $seller->id,
                'current_price' => $item['starting_price'],
                'status' => Auction::STATUS_OPEN,
            ]);
        }
    }
}
