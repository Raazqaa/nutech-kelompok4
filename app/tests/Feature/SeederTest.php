<?php

use App\Models\Auction;
use Database\Seeders\DatabaseSeeder;

test('seeder mengisi semua kategori dan tidak dobel saat dijalankan ulang', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Auction::count())->toBe(9)
        ->and(Auction::distinct()->pluck('category')->sort()->values()->all())
        ->toBe(collect(Auction::CATEGORIES)->sort()->values()->all());
});
