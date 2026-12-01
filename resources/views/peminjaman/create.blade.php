@extends('layouts.app')
@section('title', 'Pinjam buku')

@section('content')
@php
    $maks = config('peminjaman.maks_pinjaman_aktif');
    $penuh = $jumlahAktif >= $maks;
    $terkunci = $penuh || $adaTunggakan || $bukuTersedia->isEmpty();
@endphp

<header class="page-head">
    <div>
        <p class="kicker">Formulir peminjaman</p>
        <h1>Pinjam buku</h1>
        <p class="lead">Daftar pilihan hanya berisi buku yang stoknya masih ada. Setelah disimpan, stok buku berkurang satu.</p>
    </div>
</header>

<div class="form-layout">
    <form class="panel" method="post" action="{{ route('pinjaman.store') }}">
        @csrf

        @if ($penuh)
            <div class="notice error">Kamu sudah meminjam {{ $jumlahAktif }} buku (batas {{ $maks }}). Kembalikan salah satu dulu.</div>
        @elseif ($adaTunggakan)
            <div class="notice error">Masih ada denda yang belum lunas. Selesaikan di petugas sebelum meminjam lagi.</div>
        @elseif ($bukuTersedia->isEmpty())
            <div class="notice error">Semua buku sedang dipinjam. Coba lagi nanti.</div>
        @endif

        <div class="preview" id="preview" aria-live="polite">
            <div class="cover generated" id="pv-cover" style="background: var(--rule-strong)"></div>
            <div>
                <div class="label" id="pv-kat">Belum ada buku dipilih</div>
                <h3 id="pv-judul" style="margin:6px 0 2px">Pilih dari daftar di bawah</h3>
                <div class="small muted" id="pv-penulis"></div>
                <div class="small mono" id="pv-stok" style="margin-top:8px"></div>
            </div>
        </div>

        <div class="field">
            <label for="buku_id">Buku</label>
            <select id="buku_id" name="buku_id" required @disabled($terkunci) @class(['is-invalid' => $errors->has('buku_id')])>
                <option value="">— Pilih buku yang tersedia —</option>
                @foreach (\App\Models\Buku::KATEGORI as $kunci => $label)
                    @php($kelompok = $bukuTersedia->where('kategori', $kunci))
                    @if ($kelompok->isNotEmpty())
                        <optgroup label="{{ $label }}">
                            @foreach ($kelompok as $b)
                                <option value="{{ $b->id }}" @selected((int) $dipilih === $b->id)
                                        data-judul="{{ $b->judul }}" data-penulis="{{ $b->penulis }}"
                                        data-kat="{{ $b->kategoriLabel() }}" data-stok="{{ $b->stok }}"
                                        data-cover="{{ $b->coverUrl() }}" data-warna="{{ $b->warnaSampul() }}">
                                    {{ $b->judul }} — {{ $b->penulis }} (stok {{ $b->stok }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                @endforeach
            </select>
            @error('buku_id')<span class="err">{{ $message }}</span>@enderror
        </div>

        <div class="grid-2">
            <div class="field">
                <span class="label">Tanggal pinjam</span>
                <span class="mono">{{ today()->translatedFormat('l, j F Y') }}</span>
            </div>
            <div class="field">
                <span class="label">Jatuh tempo</span>
                <span class="mono">{{ today()->addDays(config('peminjaman.lama_pinjam'))->translatedFormat('l, j F Y') }}</span>
            </div>
        </div>

        <div class="field">
            <label for="catatan">Catatan <span class="muted" style="text-transform:none;letter-spacing:0;font-weight:400">(opsional)</span></label>
            <textarea id="catatan" name="catatan" maxlength="500" placeholder="Misalnya: untuk tugas kuliah" @disabled($terkunci)>{{ old('catatan') }}</textarea>
            @error('catatan')<span class="err">{{ $message }}</span>@enderror
        </div>

        <div class="form-actions">
            <a class="btn ghost" href="{{ route('pinjaman.index') }}">Batal</a>
            <button class="btn green" type="submit" @disabled($terkunci)>Catat peminjaman</button>
        </div>
    </form>

    <aside class="aside-note">
        <h3>Aturan pinjam</h3>
        <ol>
            <li>Masa pinjam <b>{{ config('peminjaman.lama_pinjam') }} hari</b>, maksimal <b>{{ $maks }} buku</b> sekaligus. Saat ini kamu meminjam {{ $jumlahAktif }}.</li>
            <li>Terlambat 1–{{ config('peminjaman.batas_hilang') }} hari dari jatuh tempo: denda <b>Rp{{ number_format(config('peminjaman.denda_per_hari'), 0, ',', '.') }} per hari</b>.</li>
            <li>Lewat {{ config('peminjaman.batas_hilang') }} hari: buku dianggap tidak dikembalikan dan dendanya <b>sebesar harga buku</b>.</li>
            <li>Judul yang sama tidak bisa dipinjam dua kali bersamaan.</li>
        </ol>
    </aside>
</div>

<script>
(() => {
    const pilih = document.getElementById('buku_id');
    const el = id => document.getElementById(id);
    const tampil = () => {
        const o = pilih.selectedOptions[0];
        const c = el('pv-cover');
        if (!o || !o.value) return;
        el('pv-kat').textContent = o.dataset.kat;
        el('pv-judul').textContent = o.dataset.judul;
        el('pv-penulis').textContent = o.dataset.penulis;
        el('pv-stok').textContent = 'Stok ' + o.dataset.stok + ' → ' + (o.dataset.stok - 1) + ' setelah dipinjam';
        c.innerHTML = '';
        if (o.dataset.cover) {
            c.className = 'cover';
            const img = new Image(); img.src = o.dataset.cover; img.alt = '';
            c.appendChild(img);
        } else {
            c.className = 'cover generated';
            c.style.background = o.dataset.warna;
        }
    };
    pilih.addEventListener('change', tampil);
    tampil();
})();
</script>
@endsection
