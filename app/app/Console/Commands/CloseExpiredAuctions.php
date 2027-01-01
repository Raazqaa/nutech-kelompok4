<?php

namespace App\Console\Commands;

use App\Services\AuctionService;
use Illuminate\Console\Command;

class CloseExpiredAuctions extends Command
{
    protected $signature = 'auctions:close';

    protected $description = 'Tutup otomatis semua lelang yang sudah melewati batas waktu.';

    public function handle(AuctionService $auctionService): int
    {
        $closed = $auctionService->closeExpiredAuctions();

        $this->info("Berhasil menutup {$closed} lelang.");

        return self::SUCCESS;
    }
}
