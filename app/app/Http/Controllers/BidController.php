<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Services\AuctionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BidController extends Controller
{
    public function __construct(
        private readonly AuctionService $auctionService,
    ) {}

    public function store(Request $request, Auction $auction): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
        ]);

        try {
            $this->auctionService->placeBid($auction, $request->user(), (int) $validated['amount']);
        } catch (DomainException $exception) {
            return back()
                ->withErrors(['amount' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('auctions.show', $auction)
            ->with('success', 'Penawaran Anda berhasil dipasang!');
    }
}
