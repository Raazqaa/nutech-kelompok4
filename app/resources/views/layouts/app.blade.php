<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'LelangSisa') — Marketplace Lelang Makanan Sisa Layak Jual</title>
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <link rel="stylesheet" href="{{ asset('css/lelangsisa.css') }}">
    <script src="{{ asset('js/lelangsisa.js') }}" defer></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">
    <nav class="nav bg-white border-b border-slate-200">
        <div class="container nav-inner max-w-6xl mx-auto px-4 py-3 flex items-center justify-between flex-wrap gap-3">
            <a href="{{ route('auctions.index') }}" class="brand text-xl font-bold text-emerald-700">LelangSisa</a>
            <div class="nav-links flex items-center gap-3 flex-wrap">
                <a href="{{ route('auctions.index') }}" class="btn btn-outline text-sm">Katalog</a>
                @auth
                    @if (auth()->user()->isSeller())
                        <a href="{{ route('auctions.mine') }}" class="btn btn-outline text-sm">Barang Saya</a>
                        <a href="{{ route('auctions.create') }}" class="btn btn-primary text-sm">+ Tambah Lelang</a>
                    @endif
                    <span class="badge badge-closed">{{ auth()->user()->name }} ({{ auth()->user()->role === 'seller' ? 'Penjual' : 'Pembeli' }})</span>
                    <form class="u1" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline text-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline text-sm">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary text-sm">Daftar</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container max-w-6xl mx-auto px-4 py-6 flex-1 w-full">
        @if (session('success'))
            <div class="alert alert-success bg-emerald-100 text-emerald-900 border border-emerald-300 rounded-lg px-4 py-3 mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error bg-red-100 text-red-900 border border-red-300 rounded-lg px-4 py-3 mb-4">
                <ul class="u2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 py-5 text-center text-sm text-slate-500">
        LelangSisa v{{ config('lelangsisa.version') }} — Selamatkan makanan sisa layak jual melalui lelang transparan.
    </footer>
</body>
</html>
