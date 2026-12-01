<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Katalog') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php($u = auth()->user())
<header class="masthead">
    <div class="wrap">
        <a class="brand" href="{{ route('katalog.index') }}"><b>SPBuku</b><span>Perpustakaan</span></a>

        <nav class="nav" aria-label="Utama">
            <a href="{{ route('katalog.index') }}" @class(['on' => request()->routeIs('katalog.*')])>Katalog</a>
            @if ($u?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Ringkasan</a>
                <a href="{{ route('admin.peminjaman.index') }}" @class(['on' => request()->routeIs('admin.peminjaman.*')])>Peminjaman</a>
                <a href="{{ route('admin.buku.index') }}" @class(['on' => request()->routeIs('admin.buku.*')])>Koleksi</a>
                <a href="{{ route('admin.anggota.index') }}" @class(['on' => request()->routeIs('admin.anggota.*')])>Anggota</a>
            @elseif ($u)
                <a href="{{ route('pinjaman.index') }}" @class(['on' => request()->routeIs('pinjaman.index')])>Pinjaman saya</a>
                <a href="{{ route('pinjaman.create') }}" @class(['on' => request()->routeIs('pinjaman.create')])>Pinjam buku</a>
            @endif
        </nav>

        <div class="account">
            @auth
                <span class="role-tag">{{ $u->isAdmin() ? 'Petugas' : 'Anggota' }}</span>
                <a href="{{ route('profil.edit') }}" title="Profil {{ $u->name }}">
                    @include('partials.avatar', ['user' => $u])
                </a>
                <form method="post" action="{{ route('keluar') }}">
                    @csrf
                    <button class="linkish small" type="submit">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="small">Masuk</a>
                <a href="{{ route('daftar') }}" class="btn sm">Daftar anggota</a>
            @endauth
        </div>
    </div>
</header>

@hasSection('bare')
    @yield('bare')
@else
    <main>
        <div class="wrap">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
    <footer class="colophon">
        <div class="wrap">
            {{ config('app.name') }} — masa pinjam {{ config('peminjaman.lama_pinjam') }} hari,
            denda Rp{{ number_format(config('peminjaman.denda_per_hari'), 0, ',', '.') }}/hari,
            lewat {{ config('peminjaman.batas_hilang') }} hari dari jatuh tempo dihitung sebesar harga buku.
        </div>
    </footer>
@endif
</body>
</html>
