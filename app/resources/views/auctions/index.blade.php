@extends('layouts.app')

@section('title', 'Katalog Lelang')

@section('content')
<div class="u15">
    <div>
        <h1 class="u16">Lelang Makanan Sisa Layak Jual</h1>
        <p class="u17">Hemat biaya, kurangi limbah makanan dengan penawaran langsung yang transparan.</p>
    </div>
</div>

<form action="{{ route('auctions.index') }}" method="GET" class="u18 card">
    <div class="u19">
        <label for="q">Cari Barang</label>
        <input id="q" type="text" name="q" value="{{ $search }}" placeholder="Contoh: croissant, bento, sayur...">
    </div>
    <div class="u20">
        <label for="category">Kategori</label>
        <select id="category" name="category">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
            @endforeach
        </select>
    </div>
    <div class="u21">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="open" @selected($statusFilter === 'open')>Sedang Dibuka</option>
            <option value="sold" @selected($statusFilter === 'sold')>Terjual</option>
            <option value="closed" @selected($statusFilter === 'closed')>Ditutup</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
</form>

@if ($auctions->isEmpty())
    <div class="u22 card">
        Belum ada barang lelang yang sesuai dengan filter Anda.
    </div>
@else
    <div class="grid">
        @foreach ($auctions as $auction)
            <article class="u23 card">
                <div class="u24">
                    <span class="badge badge-{{ $auction->status }}">
                        {{ $auction->status === 'open' ? 'Aktif' : ($auction->status === 'sold' ? 'Terjual' : 'Ditutup') }}
                    </span>
                    <span class="u25">{{ $auction->category }}</span>
                </div>
                <h2 class="u26">
                    <a class="u27" href="{{ route('auctions.show', $auction) }}">
                        {{ $auction->title }}
                    </a>
                </h2>
                <p class="u28">
                    {{ \Illuminate\Support\Str::limit($auction->description, 95) }}
                </p>
                <div class="u29">
                    Jumlah: <strong>{{ $auction->quantity }}</strong> &bull; {{ $auction->bids_count }} bid
                </div>
                <div class="u30">
                    <div>
                        <div class="u31">Harga Saat Ini</div>
                        <div class="u32">
                            Rp {{ number_format($auction->current_price, 0, ',', '.') }}
                        </div>
                    </div>
                    <a href="{{ route('auctions.show', $auction) }}" class="btn btn-primary">Lihat</a>
                </div>
                <div class="u33">
                    Berakhir: {{ $auction->ends_at->format('d M Y H:i') }} WIB
                </div>
            </article>
        @endforeach
    </div>

    <div class="u34">
        {{ $auctions->links() }}
    </div>
@endif
@endsection
