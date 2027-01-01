@extends('layouts.app')

@section('title', $auction->title)

@section('content')
<a class="u36" href="{{ route('auctions.index') }}">&larr; Kembali ke Katalog</a>

<div class="u37">
    <section class="card">
        <div class="u38">
            <span class="badge badge-{{ $auction->status }}">
                {{ $auction->status === 'open' ? 'Lelang Aktif' : ($auction->status === 'sold' ? 'Terjual' : 'Ditutup') }}
            </span>
            <span class="u39">{{ $auction->category }}</span>
        </div>
        <h1 class="u40">{{ $auction->title }}</h1>
        <p class="u41">{{ $auction->description }}</p>

        <table>
            <tr><th>Penjual</th><td>{{ $auction->seller->name }}</td></tr>
            <tr><th>Jumlah</th><td>{{ $auction->quantity }}</td></tr>
            <tr><th>Harga Awal</th><td>Rp {{ number_format($auction->starting_price, 0, ',', '.') }}</td></tr>
            <tr><th>Kenaikan Min.</th><td>Rp {{ number_format($auction->min_increment, 0, ',', '.') }}</td></tr>
            <tr><th>Layak Konsumsi s.d.</th><td>{{ $auction->expires_at->format('d M Y H:i') }} WIB</td></tr>
            <tr><th>Lelang Berakhir</th><td>{{ $auction->ends_at->format('d M Y H:i') }} WIB</td></tr>
            @if ($auction->winner)
                <tr><th>Pemenang</th><td><strong>{{ $auction->winner->name }}</strong></td></tr>
            @endif
        </table>
    </section>

    <section class="card">
        <div class="u39">Harga Tertinggi Saat Ini</div>
        <div class="u42">
            Rp {{ number_format($auction->current_price, 0, ',', '.') }}
        </div>

        @if ($auction->isOpen())
            @auth
                @if (auth()->user()->isBuyer())
                    <form class="u43" action="{{ route('bids.store', $auction) }}" method="POST">
                        @csrf
                        <div class="field">
                            <label for="amount">Nominal Penawaran Anda (min. Rp {{ number_format($minimumNextBid, 0, ',', '.') }})</label>
                            <input id="amount" type="number" name="amount" min="{{ $minimumNextBid }}" step="500" value="{{ old('amount', $minimumNextBid) }}" required>
                        </div>
                        <button type="submit" class="u5 btn btn-primary">Pasang Bid Sekarang</button>
                    </form>
                @else
                    <div class="u44 alert">
                        Akun penjual tidak dapat memasang penawaran. Masuk sebagai pembeli untuk ikut lelang.
                    </div>
                @endif
            @else
                <div class="u45 alert">
                    <a class="u46" href="{{ route('login') }}">Masuk</a> sebagai pembeli untuk memasang penawaran.
                </div>
            @endauth
        @else
            <div class="u45 alert">
                Lelang ini sudah ditutup.
            </div>
        @endif

        <h2 class="u47">Riwayat Penawaran ({{ $auction->bids->count() }})</h2>
        @if ($auction->bids->isEmpty())
            <p class="u48">Belum ada penawaran.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Pembeli</th>
                        <th>Nominal</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auction->bids as $bid)
                        <tr>
                            <td>{{ $bid->buyer->name }}</td>
                            <td><strong>Rp {{ number_format($bid->amount, 0, ',', '.') }}</strong></td>
                            <td class="u25">{{ $bid->created_at->format('d M H:i:s') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
