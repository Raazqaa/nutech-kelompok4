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

        if (Auction::query()->exists()) {
            return;
        }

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
        ];

        foreach ($items as $item) {
            Auction::create([
                ...$item,
                'seller_id' => $seller->id,
                'current_price' => $item['starting_price'],
                'status' => Auction::STATUS_OPEN,
            ]);
        }
    }
}
