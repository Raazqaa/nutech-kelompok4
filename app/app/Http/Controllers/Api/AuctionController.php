<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use App\Services\AuctionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuctionController extends Controller
{
    public function index(): JsonResponse
    {
        $page = Auction::query()->open()->orderBy('ends_at')->paginate(9);

        return response()->json([
            'data' => array_map($this->present(...), $page->items()),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function show(Auction $auction): JsonResponse
    {
        return response()->json(['data' => $this->present($auction)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(Auction::rules());

        $auction = Auction::create([
            ...$validated,
            'seller_id' => $request->user()->id,
            'current_price' => $validated['starting_price'],
            'status' => Auction::STATUS_OPEN,
        ]);

        Log::info('auction.created', ['auction_id' => $auction->id, 'seller_id' => $auction->seller_id]);

        return response()->json(['data' => $this->present($auction)], 201);
    }

    public function update(Request $request, Auction $auction): JsonResponse
    {
        $this->authorizeOwnership($request, $auction);

        if ($auction->bids()->exists() || $auction->status !== Auction::STATUS_OPEN) {
            return response()->json(['message' => 'Barang yang sudah ditawar atau ditutup tidak dapat diubah.'], 409);
        }

        $validated = $request->validate(Auction::rules());
        $auction->update([...$validated, 'current_price' => $validated['starting_price']]);

        Log::info('auction.updated', ['auction_id' => $auction->id, 'seller_id' => $auction->seller_id]);

        return response()->json(['data' => $this->present($auction)]);
    }

    public function destroy(Request $request, Auction $auction): JsonResponse
    {
        $this->authorizeOwnership($request, $auction);

        if ($auction->bids()->exists()) {
            return response()->json(['message' => 'Barang yang sudah memiliki penawaran tidak dapat dihapus.'], 409);
        }

        $auction->delete();

        Log::info('auction.deleted', ['auction_id' => $auction->id, 'seller_id' => $auction->seller_id]);

        return response()->json(null, 204);
    }

    public function bid(Request $request, Auction $auction, AuctionService $service): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
        ]);

        try {
            $service->placeBid($auction, $request->user(), (int) $validated['amount']);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $this->present($auction->refresh())], 201);
    }

    private function authorizeOwnership(Request $request, Auction $auction): void
    {
        if ($auction->seller_id !== $request->user()->id) {
            abort(403, 'Anda hanya dapat mengelola barang lelang milik sendiri.');
        }
    }

    /**
     * Kolom yang boleh keluar lewat API (tanpa data pribadi penjual/pembeli).
     *
     * @return array<string, mixed>
     */
    private function present(Auction $auction): array
    {
        return $auction->only([
            'id', 'seller_id', 'title', 'description', 'category', 'quantity',
            'starting_price', 'current_price', 'min_increment', 'expires_at', 'ends_at', 'status',
        ]);
    }
}
