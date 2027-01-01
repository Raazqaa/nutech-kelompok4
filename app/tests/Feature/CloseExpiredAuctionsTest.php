<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;

test('artisan command closes expired auctions and marks winners', function () {
    $buyerLow = User::factory()->buyer()->create();
    $buyerHigh = User::factory()->buyer()->create();

    $withBids = Auction::factory()->expired()->create([
        'starting_price' => 10000,
        'current_price' => 10000,
    ]);
    Bid::factory()->create(['auction_id' => $withBids->id, 'buyer_id' => $buyerLow->id, 'amount' => 12000]);
    Bid::factory()->create(['auction_id' => $withBids->id, 'buyer_id' => $buyerHigh->id, 'amount' => 18000]);

    $noBids = Auction::factory()->expired()->create();
    $stillOpen = Auction::factory()->create(['ends_at' => now()->addHours(2)]);

    $this->artisan('auctions:close')
        ->expectsOutput('Berhasil menutup 2 lelang.')
        ->assertSuccessful();

    expect($withBids->fresh())
        ->status->toBe(Auction::STATUS_SOLD)
        ->winner_id->toBe($buyerHigh->id)
        ->current_price->toBe(18000)
        ->closed_at->not->toBeNull();

    expect($noBids->fresh())
        ->status->toBe(Auction::STATUS_CLOSED)
        ->winner_id->toBeNull()
        ->closed_at->not->toBeNull();

    expect($stillOpen->fresh()->status)->toBe(Auction::STATUS_OPEN);
});
