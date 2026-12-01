@extends('layouts.app')
@section('title', 'Ringkasan')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker">{{ today()->translatedFormat('l, j F Y') }}</p>
        <h1>Ringkasan perpustakaan</h1>
    </div>
    <div style="display:flex;gap:10px">
        <a class="btn ghost" href="{{ route('admin.peminjaman.index') }}">Semua peminjaman</a>
        <a class="btn" href="{{ route('admin.buku.create') }}">Tambah buku</a>
    </div>
</header>

<div class="figures-row">
    <div><b>{{ $angka['judul'] }}</b><span>judul buku</span></div>
    <div><b>{{ $angka['eksemplar'] }}</b><span>eksemplar di rak</span></div>
    <div><b>{{ $angka['dipinjam'] }}</b><span>sedang dipinjam</span></div>
    <div><b>{{ $angka['peminjam'] }}</b><span>anggota terdaftar</span></div>
    <div @class(['red' => $angka['tunggakan'] > 0])><b class="mono" style="font-size:1.5rem">Rp{{ number_format($angka['tunggakan'], 0, ',', '.') }}</b><span>denda belum lunas</span></div>
</div>

<div class="two-col section">
    <section>
        <div class="section-head">
            <h2>Lewat jatuh tempo</h2>
            <span class="count">{{ $lewatTempo->count() }} buku</span>
        </div>
        @if ($lewatTempo->isEmpty())
            <p class="muted">Tidak ada pinjaman yang terlambat. Bagus.</p>
        @else
            <ul class="list">
                @foreach ($lewatTempo as $p)
                    <li>
                        <div class="who">
                            <b>{{ $p->buku->judul }}</b>
                            <div class="small muted">{{ $p->user->name }} · tempo {{ $p->tanggal_jatuh_tempo->format('d/m/Y') }}</div>
                        </div>
                        <div style="text-align:right">
                            <span class="pill red">telat {{ $p->hariTelat(today()) }} hari</span>
                            <div class="small mono" style="margin-top:4px">Rp{{ number_format($p->perkiraanDenda(), 0, ',', '.') }}</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="section-head section">
            <h2>Aktivitas terbaru</h2>
        </div>
        <ul class="list">
            @forelse ($terbaru as $p)
                <li>
                    <div class="who">
                        <b>{{ $p->buku->judul }}</b>
                        <div class="small muted">{{ $p->user->name }} · {{ $p->tanggal_pinjam->translatedFormat('j M') }}</div>
                    </div>
                    @include('partials.stamp', ['status' => $p->status])
                </li>
            @empty
                <li class="muted">Belum ada peminjaman.</li>
            @endforelse
        </ul>
    </section>

    <aside>
        <div class="section-head">
            <h2>Tidak dikembalikan</h2>
            <span class="count">{{ $hilang->count() }}</span>
        </div>
        @if ($hilang->isEmpty())
            <p class="muted small">Tidak ada buku yang lewat batas {{ config('peminjaman.batas_hilang') }} hari.</p>
        @else
            <ul class="list">
                @foreach ($hilang as $p)
                    <li>
                        <div class="who"><b>{{ $p->buku->judul }}</b><div class="small muted">{{ $p->user->name }}</div></div>
                        <form method="post" action="{{ route('admin.peminjaman.lunasi', $p) }}" onsubmit="return confirm('Tandai denda ini sudah dibayar?')">
                            @csrf @method('patch')
                            <button class="btn ghost sm" type="submit">Lunas · Rp{{ number_format($p->denda, 0, ',', '.') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="section-head section">
            <h2>Stok habis</h2>
            <span class="count">{{ $stokHabis->count() }}</span>
        </div>
        @if ($stokHabis->isEmpty())
            <p class="muted small">Semua judul masih punya stok.</p>
        @else
            <ul class="list">
                @foreach ($stokHabis as $b)
                    <li><span>{{ $b->judul }}</span><a class="small" href="{{ route('admin.buku.edit', $b) }}">ubah stok</a></li>
                @endforeach
            </ul>
        @endif
    </aside>
</div>
@endsection
