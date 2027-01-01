@extends('layouts.app')

@section('title', 'Edit Barang Lelang')

@section('content')
<div class="u12 card">
    <h1 class="u13">Edit Barang Lelang</h1>
    <form action="{{ route('auctions.update', $auction) }}" method="POST">
        @csrf
        @method('PUT')
        @include('auctions._form', ['auction' => $auction])
        <div class="u14">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('auctions.mine') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
