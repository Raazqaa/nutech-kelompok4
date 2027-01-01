<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;

test('public catalog lists open auctions and supports filters', function () {
    Auction::factory()->create([
        'title' => 'Roti Croissant Enak',
        'category' => 'Bakery & Roti',
        'status' => Auction::STATUS_OPEN,
    ]);
    Auction::factory()->create([
        'title' => 'Bento Spesial',
        'category' => 'Makanan Siap Saji',
        'status' => Auction::STATUS_OPEN,
    ]);
    Auction::factory()->closed()->create([
        'title' => 'Barang Lama',
    ]);

    $this->get(route('auctions.index'))
        ->assertOk()
        ->assertSee('Roti Croissant Enak')
        ->assertSee('Bento Spesial')
        ->assertDontSee('Barang Lama');

    $this->get(route('auctions.index', ['category' => 'Bakery & Roti', 'q' => 'Croissant']))
        ->assertOk()
        ->assertSee('Roti Croissant Enak')
        ->assertDontSee('Bento Spesial');

    $this->get(route('auctions.index', ['status' => Auction::STATUS_CLOSED]))
        ->assertOk()
        ->assertSee('Barang Lama');
});

test('seller can create, view, update, and delete own auction', function () {
    $seller = User::factory()->seller()->create();
    $this->actingAs($seller);

    $this->get(route('auctions.create'))->assertOk();

    $payload = [
        'title' => 'Donat Coklat Sisa Produksi',
        'description' => 'Masih lembut dan layak konsumsi hingga besok.',
        'category' => 'Bakery & Roti',
        'quantity' => '2 kotak',
        'starting_price' => 20000,
        'min_increment' => 2000,
        'ends_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
        'expires_at' => now()->addHours(10)->format('Y-m-d H:i:s'),
    ];

    $this->post(route('auctions.store'), $payload)
        ->assertRedirect();

    $auction = Auction::query()->where('title', 'Donat Coklat Sisa Produksi')->firstOrFail();

    $this->get(route('auctions.mine'))->assertOk()->assertSee('Donat Coklat Sisa Produksi');
    $this->get(route('auctions.show', $auction))->assertOk()->assertSee('Donat Coklat Sisa Produksi');
    $this->get(route('auctions.edit', $auction))->assertOk();

    $this->put(route('auctions.update', $auction), [
        ...$payload,
        'title' => 'Donat Coklat Premium',
        'starting_price' => 25000,
    ])->assertRedirect(route('auctions.mine'));

    $this->assertDatabaseHas('auctions', [
        'id' => $auction->id,
        'title' => 'Donat Coklat Premium',
        'current_price' => 25000,
    ]);

    $this->delete(route('auctions.destroy', $auction))
        ->assertRedirect(route('auctions.mine'));

    $this->assertDatabaseMissing('auctions', ['id' => $auction->id]);
});

test('buyer cannot access seller routes and other seller cannot modify auction', function () {
    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $auction = Auction::factory()->for($seller, 'seller')->create();

    $this->actingAs($buyer)->get(route('auctions.mine'))->assertForbidden();
    $this->actingAs($buyer)->get(route('auctions.create'))->assertForbidden();

    $this->actingAs($otherSeller)->get(route('auctions.edit', $auction))->assertForbidden();
    $this->actingAs($otherSeller)->delete(route('auctions.destroy', $auction))->assertForbidden();
});

test('auction with existing bids cannot be edited or deleted', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $auction = Auction::factory()->for($seller, 'seller')->create(['starting_price' => 10000, 'current_price' => 12000]);

    Bid::factory()->create([
        'auction_id' => $auction->id,
        'buyer_id' => $buyer->id,
        'amount' => 12000,
    ]);

    $this->actingAs($seller);

    $this->get(route('auctions.edit', $auction))->assertStatus(409);

    $this->put(route('auctions.update', $auction), [
        'title' => 'Ubah Judul',
        'description' => 'Deskripsi baru',
        'category' => 'Bakery & Roti',
        'quantity' => '1 kotak',
        'starting_price' => 15000,
        'min_increment' => 1000,
        'ends_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
        'expires_at' => now()->addHours(10)->format('Y-m-d H:i:s'),
    ])->assertRedirect(route('auctions.mine'))->assertSessionHasErrors('auction');

    $this->delete(route('auctions.destroy', $auction))
        ->assertRedirect(route('auctions.mine'))
        ->assertSessionHasErrors('auction');
});
