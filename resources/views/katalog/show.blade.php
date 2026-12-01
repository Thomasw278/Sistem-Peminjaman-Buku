@extends('layouts.app')
@section('title', $buku->judul)

@section('content')
<p class="small" style="margin-bottom:24px"><a href="{{ route('katalog.index') }}">← Kembali ke katalog</a></p>

<article class="detail">
    @include('partials.cover', ['buku' => $buku])

    <div>
        <span class="pill">{{ $buku->kategoriLabel() }}</span>
        <h1>{{ $buku->judul }}</h1>
        <p class="by">{{ $buku->penulis }}</p>

        <dl class="facts">
            <div><dt>Penerbit</dt><dd>{{ $buku->penerbit ?: '—' }}</dd></div>
            <div><dt>Tahun</dt><dd>{{ $buku->tahun_terbit ?: '—' }}</dd></div>
            <div><dt>Stok</dt><dd>{{ $buku->stok }}</dd></div>
            <div><dt>Harga</dt><dd>Rp{{ number_format($buku->harga_buku, 0, ',', '.') }}</dd></div>
        </dl>

        @if ($buku->deskripsi)
            <p class="desc">{{ $buku->deskripsi }}</p>
        @endif

        <div class="actions">
            @guest
                <a class="btn" href="{{ route('login') }}">Masuk untuk meminjam</a>
                <span class="small muted">Belum punya akun? <a href="{{ route('daftar') }}">Daftar anggota</a></span>
            @else
                @if (auth()->user()->isAdmin())
                    <a class="btn ghost" href="{{ route('admin.buku.edit', $buku) }}">Ubah data buku</a>
                @elseif ($buku->stok > 0)
                    <a class="btn green" href="{{ route('pinjaman.create', ['buku' => $buku->id]) }}">Pinjam buku ini</a>
                    <span class="small muted">Dikembalikan paling lambat {{ today()->addDays(config('peminjaman.lama_pinjam'))->translatedFormat('j F Y') }}.</span>
                @else
                    <button class="btn" disabled>Stok habis</button>
                @endif
            @endguest
        </div>
    </div>
</article>
@endsection
