@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="u3 card max-w-md mx-auto bg-white rounded-xl border border-slate-200 p-6">
    <h1 class="u4">Daftar Akun LelangSisa</h1>
    <form action="{{ route('register.store') }}" method="POST">
        @csrf
        <div class="field mb-3">
            <label for="name">Nama Lengkap / Toko</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100">
        </div>
        <div class="field mb-3">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="150">
        </div>
        <div class="field mb-3">
            <label for="role">Peran Akun</label>
            <select id="role" name="role" required>
                <option value="buyer" @selected(old('role') === 'buyer')>Pembeli (pasang penawaran)</option>
                <option value="seller" @selected(old('role') === 'seller')>Penjual (kelola barang lelang)</option>
            </select>
        </div>
        <div class="field mb-3">
            <label for="password">Kata Sandi (min. 8 karakter)</label>
            <input id="password" type="password" name="password" required minlength="8">
        </div>
        <div class="field mb-4">
            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8">
        </div>
        <button type="submit" class="u5 btn btn-primary">Buat Akun</button>
    </form>
    <p class="u6">
        Sudah punya akun? <a class="u7" href="{{ route('login') }}">Masuk di sini</a>
    </p>
</div>
@endsection
