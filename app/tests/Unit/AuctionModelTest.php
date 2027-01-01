<?php

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;

test('user role helpers and relationships work', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $auction = Auction::factory()->for($seller, 'seller')->create();
    $bid = Bid::factory()->create(['auction_id' => $auction->id, 'buyer_id' => $buyer->id, 'amount' => $auction->starting_price]);

    expect($seller->isSeller())->toBeTrue()
        ->and($seller->isBuyer())->toBeFalse()
        ->and($buyer->isBuyer())->toBeTrue()
        ->and($seller->auctions)->toHaveCount(1)
        ->and($buyer->bids)->toHaveCount(1)
        ->and($bid->auction->id)->toBe($auction->id)
        ->and($bid->buyer->id)->toBe($buyer->id);
});

test('auction minimumNextBid uses starting price before first bid and increments afterwards', function () {
    $auction = Auction::factory()->create([
        'starting_price' => 15000,
        'current_price' => 15000,
        'min_increment' => 3000,
    ]);

    expect($auction->isOpen())->toBeTrue()
        ->and($auction->minimumNextBid())->toBe(15000);

    Bid::factory()->create(['auction_id' => $auction->id, 'amount' => 15000]);

    expect($auction->fresh()->minimumNextBid())->toBe(18000);
});
