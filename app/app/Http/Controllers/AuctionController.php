<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuctionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Auction::query()
            ->with('seller')
            ->withCount('bids');

        $statusFilter = (string) $request->query('status', Auction::STATUS_OPEN);
        if (in_array($statusFilter, [Auction::STATUS_OPEN, Auction::STATUS_SOLD, Auction::STATUS_CLOSED], true)) {
            $query->where('status', $statusFilter);
        }

        $category = $request->query('category');
        if (is_string($category) && in_array($category, Auction::CATEGORIES, true)) {
            $query->where('category', $category);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        $auctions = $query
            ->orderBy('ends_at')
            ->paginate(9)
            ->withQueryString();

        return view('auctions.index', [
            'auctions' => $auctions,
            'categories' => Auction::CATEGORIES,
            'statusFilter' => $statusFilter,
            'selectedCategory' => $category,
            'search' => $search,
        ]);
    }

    public function show(Auction $auction): View
    {
        $auction->load(['seller', 'winner', 'bids.buyer']);

        return view('auctions.show', [
            'auction' => $auction,
            'minimumNextBid' => $auction->minimumNextBid(),
        ]);
    }

    public function mine(): View
    {
        $auctions = Auction::query()
            ->where('seller_id', Auth::id())
            ->withCount('bids')
            ->with('winner')
            ->latest()
            ->paginate(10);

        return view('auctions.mine', ['auctions' => $auctions]);
    }

    public function create(): View
    {
        return view('auctions.create', [
            'categories' => Auction::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(Auction::rules());

        $auction = Auction::create([
            ...$validated,
            'seller_id' => Auth::id(),
            'current_price' => $validated['starting_price'],
            'status' => Auction::STATUS_OPEN,
        ]);

        Log::info('auction.created', [
            'auction_id' => $auction->id,
            'seller_id' => Auth::id(),
            'starting_price' => $auction->starting_price,
        ]);

        return redirect()
            ->route('auctions.show', $auction)
            ->with('success', 'Barang lelang berhasil ditambahkan.');
    }

    public function edit(Auction $auction): View
    {
        $this->authorizeOwnership($auction);

        if ($auction->bids()->exists() || $auction->status !== Auction::STATUS_OPEN) {
            abort(409, 'Barang yang sudah memiliki penawaran atau sudah ditutup tidak dapat diubah.');
        }

        return view('auctions.edit', [
            'auction' => $auction,
            'categories' => Auction::CATEGORIES,
        ]);
    }

    public function update(Request $request, Auction $auction): RedirectResponse
    {
        $this->authorizeOwnership($auction);

        if ($auction->bids()->exists() || $auction->status !== Auction::STATUS_OPEN) {
            return redirect()
                ->route('auctions.mine')
                ->withErrors(['auction' => 'Barang yang sudah ditawar atau ditutup tidak dapat diubah.']);
        }

        $validated = $request->validate(Auction::rules());

        $auction->update([
            ...$validated,
            'current_price' => $validated['starting_price'],
        ]);

        Log::info('auction.updated', [
            'auction_id' => $auction->id,
            'seller_id' => Auth::id(),
        ]);

        return redirect()
            ->route('auctions.mine')
            ->with('success', 'Barang lelang berhasil diperbarui.');
    }

    public function destroy(Auction $auction): RedirectResponse
    {
        $this->authorizeOwnership($auction);

        if ($auction->bids()->exists()) {
            return redirect()
                ->route('auctions.mine')
                ->withErrors(['auction' => 'Barang yang sudah memiliki penawaran tidak dapat dihapus.']);
        }

        $auctionId = $auction->id;
        $auction->delete();

        Log::info('auction.deleted', [
            'auction_id' => $auctionId,
            'seller_id' => Auth::id(),
        ]);

        return redirect()
            ->route('auctions.mine')
            ->with('success', 'Barang lelang berhasil dihapus.');
    }

    private function authorizeOwnership(Auction $auction): void
    {
        if ($auction->seller_id !== Auth::id()) {
            abort(403, 'Anda hanya dapat mengelola barang lelang milik sendiri.');
        }
    }
}
