<?php

namespace App\Services;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuctionService
{
    /**
     * Place a bid atomically with row-level locking to avoid race conditions.
     *
     * @throws DomainException
     */
    public function placeBid(Auction $auction, User $buyer, int $amount): Bid
    {
        return DB::transaction(function () use ($auction, $buyer, $amount): Bid {
            $locked = Auction::query()
                ->whereKey($auction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isOpen()) {
                throw new DomainException('Lelang sudah ditutup dan tidak menerima penawaran baru.');
            }

            if ($locked->seller_id === $buyer->id) {
                throw new DomainException('Penjual tidak dapat menawar barang miliknya sendiri.');
            }

            $minimumBid = $locked->minimumNextBid();

            if ($amount < $minimumBid) {
                $formatted = number_format($minimumBid, 0, ',', '.');
                throw new DomainException("Nominal penawaran minimal adalah Rp {$formatted}.");
            }

            $bid = Bid::create([
                'auction_id' => $locked->id,
                'buyer_id' => $buyer->id,
                'amount' => $amount,
            ]);

            $locked->update([
                'current_price' => $amount,
            ]);

            Log::info('bid.placed', [
                'auction_id' => $locked->id,
                'bid_id' => $bid->id,
                'buyer_id' => $buyer->id,
                'amount' => $amount,
            ]);

            return $bid;
        });
    }

    /**
     * Close all open auctions whose ends_at timestamp has passed.
     */
    public function closeExpiredAuctions(): int
    {
        $expiredIds = Auction::query()
            ->open()
            ->where('ends_at', '<=', now())
            ->pluck('id');

        $closedCount = 0;

        foreach ($expiredIds as $auctionId) {
            $closed = DB::transaction(function () use ($auctionId): bool {
                $auction = Auction::query()
                    ->whereKey($auctionId)
                    ->lockForUpdate()
                    ->first();

                if ($auction === null || $auction->status !== Auction::STATUS_OPEN) {
                    return false;
                }

                $highestBid = $auction->bids()->first();

                if ($highestBid !== null) {
                    $auction->update([
                        'status' => Auction::STATUS_SOLD,
                        'winner_id' => $highestBid->buyer_id,
                        'current_price' => $highestBid->amount,
                        'closed_at' => now(),
                    ]);
                } else {
                    $auction->update([
                        'status' => Auction::STATUS_CLOSED,
                        'closed_at' => now(),
                    ]);
                }

                Log::info('auction.closed', [
                    'auction_id' => $auction->id,
                    'status' => $auction->status,
                    'winner_id' => $auction->winner_id,
                    'final_price' => $auction->current_price,
                ]);

                return true;
            });

            if ($closed) {
                $closedCount++;
            }
        }

        return $closedCount;
    }
}
