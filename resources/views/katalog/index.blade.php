@extends('layouts.app')
@section('title', 'Katalog')

@section('content')
<section class="hero">
    <div>
        <p class="muted small" style="text-transform:uppercase;letter-spacing:.16em;margin-bottom:12px">Koleksi perpustakaan</p>
        <h1>Cari buku, pinjam, kembalikan tepat waktu.</h1>
        <p>Lihat koleksi tanpa perlu masuk. Untuk meminjam, daftar sebagai anggota, lalu pilih buku yang stoknya masih ada.</p>
    </div>
    <div class="figures">
        <div><b>{{ $ringkasan['judul'] }}</b><span>judul di rak</span></div>
        <div><b>{{ $ringkasan['eksemplar'] }}</b><span>eksemplar siap dipinjam</span></div>
    </div>
</section>

<div class="toolbar">
    <form method="get" action="{{ route('katalog.index') }}" role="search">
        @if ($kategori)<input type="hidden" name="kategori" value="{{ $kategori }}">@endif
        <label class="sr-only" for="cari">Cari judul atau penulis</label>
        <input id="cari" type="search" name="cari" value="{{ $cari }}" placeholder="Judul atau penulis…">
        <button class="btn ghost" type="submit">Cari</button>
    </form>
    <div class="tabs" aria-label="Kategori">
        <a href="{{ route('katalog.index', array_filter(['cari' => $cari])) }}" @class(['on' => ! $kategori])>Semua</a>
        @foreach (\App\Models\Buku::KATEGORI as $kunci => $label)
            <a href="{{ route('katalog.index', array_filter(['cari' => $cari, 'kategori' => $kunci])) }}" @class(['on' => $kategori === $kunci])>{{ $label }}</a>
        @endforeach
    </div>
</div>

@if ($buku->isEmpty())
    <div class="empty">
        <h3>Tidak ada buku yang cocok</h3>
        <p>Coba kata kunci lain atau hapus filter kategori.</p>
        <a class="btn ghost" href="{{ route('katalog.index') }}">Tampilkan semua</a>
    </div>
@else
    <div class="shelf">
        @foreach ($buku as $b)
            <a class="book" href="{{ route('katalog.show', $b) }}">
                @include('partials.cover', ['buku' => $b])
                <div>
                    <div class="title">{{ $b->judul }}</div>
                    <div class="by">{{ $b->penulis }}</div>
                    <div class="meta">
                        <span>{{ $b->kategoriLabel() }}</span>
                        @if ($b->stok > 0)
                            <span class="mono">stok {{ $b->stok }}</span>
                        @else
                            <span class="mono out">habis</span>
                        @endif
                    </div>
                </div>
            </a>
        @endforeach
    </div>
    {{ $buku->links() }}
@endif
@endsection
