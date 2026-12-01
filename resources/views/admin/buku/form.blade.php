@extends('layouts.app')
@section('title', $buku->exists ? 'Ubah buku' : 'Tambah buku')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker"><a href="{{ route('admin.buku.index') }}">Koleksi</a> / {{ $buku->exists ? 'ubah' : 'baru' }}</p>
        <h1>{{ $buku->exists ? $buku->judul : 'Tambah buku' }}</h1>
    </div>
</header>

<form class="form-layout" method="post" enctype="multipart/form-data"
      action="{{ $buku->exists ? route('admin.buku.update', $buku) : route('admin.buku.store') }}">
    @csrf
    @if ($buku->exists) @method('put') @endif

    <div class="panel">
        <div class="field">
            <label for="judul">Judul</label>
            <input id="judul" type="text" name="judul" value="{{ old('judul', $buku->judul) }}" required @class(['is-invalid' => $errors->has('judul')])>
            @error('judul')<span class="err">{{ $message }}</span>@enderror
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="penulis">Penulis</label>
                <input id="penulis" type="text" name="penulis" value="{{ old('penulis', $buku->penulis) }}" required @class(['is-invalid' => $errors->has('penulis')])>
                @error('penulis')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="penerbit">Penerbit</label>
                <input id="penerbit" type="text" name="penerbit" value="{{ old('penerbit', $buku->penerbit) }}">
                @error('penerbit')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                    @foreach (\App\Models\Buku::KATEGORI as $kunci => $label)
                        <option value="{{ $kunci }}" @selected(old('kategori', $buku->kategori) === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('kategori')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="tahun_terbit">Tahun terbit</label>
                <input id="tahun_terbit" type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $buku->tahun_terbit) }}" min="1901" max="{{ now()->year + 1 }}">
                @error('tahun_terbit')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="stok">Stok</label>
                <input id="stok" type="number" name="stok" value="{{ old('stok', $buku->stok) }}" min="0" required @class(['is-invalid' => $errors->has('stok')])>
                <span class="hint">Jumlah eksemplar yang ada di rak saat ini.</span>
                @error('stok')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="harga_buku">Harga buku (Rp)</label>
                <input id="harga_buku" type="number" name="harga_buku" value="{{ old('harga_buku', $buku->harga_buku) }}" min="0" step="500" required @class(['is-invalid' => $errors->has('harga_buku')])>
                <span class="hint">Dipakai sebagai denda bila buku tidak dikembalikan.</span>
                @error('harga_buku')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="field">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi">{{ old('deskripsi', $buku->deskripsi) }}</textarea>
            @error('deskripsi')<span class="err">{{ $message }}</span>@enderror
        </div>

        <div class="form-actions">
            <a class="btn ghost" href="{{ route('admin.buku.index') }}">Batal</a>
            <button class="btn" type="submit">{{ $buku->exists ? 'Simpan perubahan' : 'Tambah ke koleksi' }}</button>
        </div>
    </div>

    <aside>
        <p class="label" style="margin-bottom:10px">Sampul</p>
        <div style="width:180px;margin-bottom:16px">
            @if ($buku->exists)
                @include('partials.cover', ['buku' => $buku])
            @else
                <div class="cover generated" style="background: var(--rule-strong)"><span class="t">Belum ada sampul</span></div>
            @endif
        </div>
        <div class="field">
            <label for="cover" class="sr-only">File sampul</label>
            <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp">
            <span class="hint">JPG/PNG/WEBP, maks. 2 MB. Disimpan di <code class="mono">storage/app/public/cover_buku</code>. Tanpa file, sampul dibuat otomatis dari judul.</span>
            @error('cover')<span class="err">{{ $message }}</span>@enderror
            @if ($buku->cover)
                <label class="check"><input type="checkbox" name="hapus_cover" value="1"> Hapus sampul sekarang</label>
            @endif
        </div>
    </aside>
</form>
@endsection
