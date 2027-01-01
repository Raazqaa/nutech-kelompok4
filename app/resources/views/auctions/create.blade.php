@extends('layouts.app')

@section('title', 'Tambah Barang Lelang')

@section('content')
<div class="u12 card">
    <h1 class="u13">Tambah Barang Lelang</h1>
    <form action="{{ route('auctions.store') }}" method="POST">
        @csrf
        @include('auctions._form')
        <div class="u14">
            <button type="submit" class="btn btn-primary">Publikasikan Lelang</button>
            <a href="{{ route('auctions.mine') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection
