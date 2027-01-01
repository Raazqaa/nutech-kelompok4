@extends('layouts.app')

@section('title', 'Barang Lelang Saya')

@section('content')
<div class="u49">
    <h1 class="u50">Barang Lelang Saya</h1>
    <a href="{{ route('auctions.create') }}" class="btn btn-primary">+ Tambah Barang</a>
</div>

<div class="u51 card">
    @if ($auctions->isEmpty())
        <p class="u52">Anda belum menambahkan barang lelang.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Status</th>
                    <th>Harga Saat Ini</th>
                    <th>Bid</th>
                    <th>Batas Lelang</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($auctions as $auction)
                    <tr>
                        <td>
                            <a class="u53" href="{{ route('auctions.show', $auction) }}">
                                {{ $auction->title }}
                            </a>
                        </td>
                        <td>
                            <span class="badge badge-{{ $auction->status }}">
                                {{ $auction->status === 'open' ? 'Aktif' : ($auction->status === 'sold' ? 'Terjual' : 'Ditutup') }}
                            </span>
                        </td>
                        <td>Rp {{ number_format($auction->current_price, 0, ',', '.') }}</td>
                        <td>{{ $auction->bids_count }}</td>
                        <td>{{ $auction->ends_at->format('d M Y H:i') }}</td>
                        <td class="u54">
                            @if ($auction->bids_count === 0 && $auction->status === 'open')
                                <a href="{{ route('auctions.edit', $auction) }}" class="u55 btn btn-outline">Edit</a>
                                <form class="u1" action="{{ route('auctions.destroy', $auction) }}" method="POST" data-confirm="Hapus barang ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="u55 btn btn-danger">Hapus</button>
                                </form>
                            @else
                                <span class="u25">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="u56">{{ $auctions->links() }}</div>
    @endif
</div>
@endsection
