@extends('layouts.app')
@section('title', 'Koleksi')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker">Data master</p>
        <h1>Koleksi buku</h1>
    </div>
    <a class="btn" href="{{ route('admin.buku.create') }}">Tambah buku</a>
</header>

<div class="toolbar" style="padding-top:0">
    <form method="get" role="search">
        <label class="sr-only" for="cari">Cari</label>
        <input id="cari" type="search" name="cari" value="{{ $cari }}" placeholder="Judul atau penulis…">
        <button class="btn ghost" type="submit">Cari</button>
    </form>
    <span class="small muted">{{ $buku->total() }} judul</span>
</div>

@if ($buku->isEmpty())
    <div class="empty"><h3>Belum ada buku</h3><p>Tambahkan judul pertama ke koleksi.</p><a class="btn" href="{{ route('admin.buku.create') }}">Tambah buku</a></div>
@else
<div class="table-wrap">
    <table class="records">
        <thead>
            <tr><th>Buku</th><th>Kategori</th><th>Penerbit · Tahun</th><th class="num">Stok</th><th class="num">Dipinjam</th><th class="num">Harga</th><th></th></tr>
        </thead>
        <tbody>
        @foreach ($buku as $b)
            <tr>
                <td>
                    <div class="row-book">
                        @include('partials.cover', ['buku' => $b, 'size' => 'sm'])
                        <div><div class="t">{{ $b->judul }}</div><div class="small muted">{{ $b->penulis }}</div></div>
                    </div>
                </td>
                <td>{{ $b->kategoriLabel() }}</td>
                <td class="small">{{ $b->penerbit ?: '—' }}<span class="muted"> · {{ $b->tahun_terbit ?: '—' }}</span></td>
                <td class="num mono">@if ($b->stok === 0)<span class="pill red">0</span>@else{{ $b->stok }}@endif</td>
                <td class="num mono">{{ $b->sedang_dipinjam }}</td>
                <td class="num">@include('partials.rupiah', ['nilai' => $b->harga_buku])</td>
                <td>
                    <div class="row-actions">
                        <a class="btn ghost sm" href="{{ route('admin.buku.edit', $b) }}">Ubah</a>
                        <form method="post" action="{{ route('admin.buku.destroy', $b) }}" onsubmit="return confirm({{ Js::from('Hapus “'.$b->judul.'”?') }})">
                            @csrf @method('delete')
                            <button class="linkish small" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $buku->links() }}
@endif
@endsection
