@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="u8 card max-w-md mx-auto bg-white rounded-xl border border-slate-200 p-6">
    <h1 class="u4">Masuk ke LelangSisa</h1>
    <form action="{{ route('login.store') }}" method="POST">
        @csrf
        <div class="field mb-3">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="field mb-3">
            <label for="password">Kata Sandi</label>
            <input id="password" type="password" name="password" required>
        </div>
        <div class="u9 field mb-4">
            <input class="u10" id="remember" type="checkbox" name="remember">
            <label class="u11" for="remember">Ingat saya</label>
        </div>
        <button type="submit" class="u5 btn btn-primary">Masuk</button>
    </form>
    <p class="u6">
        Belum punya akun? <a class="u7" href="{{ route('register') }}">Daftar sekarang</a>
    </p>
</div>
@endsection
