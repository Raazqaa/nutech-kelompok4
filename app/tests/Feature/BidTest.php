<?php

use App\Models\Auction;
use App\Models\User;
use App\Services\AuctionService;

test('buyer can place valid first bid and subsequent higher bid', function () {
    $buyerA = User::factory()->buyer()->create();
    $buyerB = User::factory()->buyer()->create();
    $auction = Auction::factory()->create([
        'starting_price' => 20000,
        'current_price' => 20000,
        'min_increment' => 2000,
    ]);

    $this->actingAs($buyerA)
        ->post(route('bids.store', $auction), ['amount' => 20000])
        ->assertRedirect(route('auctions.show', $auction))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('auctions', [
        'id' => $auction->id,
        'current_price' => 20000,
    ]);

    // Next bid must be >= 22000
    $this->actingAs($buyerB)
        ->post(route('bids.store', $auction), ['amount' => 21000])
        ->assertSessionHasErrors('amount');

    $this->actingAs($buyerB)
        ->post(route('bids.store', $auction), ['amount' => 22000])
        ->assertRedirect(route('auctions.show', $auction))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('auctions', [
        'id' => $auction->id,
        'current_price' => 22000,
    ]);
    $this->assertDatabaseCount('bids', 2);
});

test('seller cannot place a bid', function () {
    $seller = User::factory()->seller()->create();
    $auction = Auction::factory()->for($seller, 'seller')->create();

    $this->actingAs($seller)
        ->post(route('bids.store', $auction), ['amount' => $auction->starting_price + 5000])
        ->assertForbidden();
});

test('service rejects bid on closed auction and self bidding', function () {
    $service = app(AuctionService::class);
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $closedAuction = Auction::factory()->closed()->create();
    expect(fn () => $service->placeBid($closedAuction, $buyer, 50000))
        ->toThrow(DomainException::class);

    $ownAuction = Auction::factory()->for($seller, 'seller')->create(['starting_price' => 10000]);
    expect(fn () => $service->placeBid($ownAuction, $seller, 15000))
        ->toThrow(DomainException::class);
});
