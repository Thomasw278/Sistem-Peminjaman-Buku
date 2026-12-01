@extends('layouts.app')
@section('title', 'Pinjaman saya')

@section('content')
@php
    $lama = config('peminjaman.lama_pinjam');
    $batas = config('peminjaman.batas_hilang');
    $maks = config('peminjaman.maks_pinjaman_aktif');
@endphp

<header class="page-head">
    <div>
        <p class="kicker">Kartu pinjam · {{ auth()->user()->name }}</p>
        <h1>Pinjaman saya</h1>
        <p class="lead">Buku yang masih di tanganmu ada di atas, diurutkan dari jatuh tempo terdekat. Tekan <em>Kembalikan</em> saat bukunya sudah kamu serahkan ke petugas.</p>
    </div>
    <div style="display:grid;gap:10px;justify-items:end">
        <div class="slots" title="{{ $aktif->count() }} dari {{ $maks }} slot terpakai">
            @for ($i = 0; $i < $maks; $i++)<i @class(['on' => $i < $aktif->count()])></i>@endfor
            <span>{{ $aktif->count() }}/{{ $maks }} dipinjam</span>
        </div>
        @if ($aktif->count() < $maks)
            <a class="btn" href="{{ route('pinjaman.create') }}">Pinjam buku</a>
        @endif
    </div>
</header>

@if ($tunggakan > 0)
    <div class="notice error">
        Ada denda belum lunas sebesar <b class="mono">Rp{{ number_format($tunggakan, 0, ',', '.') }}</b>.
        Selesaikan di petugas perpustakaan. Selama belum lunas, kamu belum bisa meminjam buku baru.
    </div>
@endif

<section>
    <div class="section-head">
        <h2>Sedang dipinjam</h2>
        <span class="count">{{ $aktif->count() }} buku</span>
    </div>

    @if ($aktif->isEmpty())
        <div class="empty">
            <h3>Tidak ada buku yang sedang kamu pinjam</h3>
            <p>Pilih dari katalog, lalu catat peminjamannya di sini.</p>
            <a class="btn" href="{{ route('pinjaman.create') }}">Pinjam buku</a>
        </div>
    @else
        <div class="ledger">
            <div class="ledger-head">
                <span></span><span>Buku</span><span>Dipinjam</span><span>Jatuh tempo</span><span>Keterangan</span><span></span>
            </div>
            @foreach ($aktif as $p)
                @php
                    $sisa = $p->sisaHari();
                    $telat = $p->hariTelat(today());
                    $denda = $p->perkiraanDenda();
                    $terpakai = min(100, max(4, round(($lama - $sisa) / max(1, $lama) * 100)));
                    $nada = $sisa < 0 ? 'late' : ($sisa <= 2 ? 'warn' : 'ok');
                @endphp
                <div class="loan">
                    <a href="{{ route('katalog.show', $p->buku) }}">@include('partials.cover', ['buku' => $p->buku, 'size' => 'md'])</a>
                    <div>
                        <div class="t">{{ $p->buku->judul }}</div>
                        <div class="a">{{ $p->buku->penulis }}</div>
                        @if ($p->catatan)<div class="small muted" style="margin-top:4px">“{{ $p->catatan }}”</div>@endif
                    </div>
                    <div class="d"><small>Dipinjam</small>{{ $p->tanggal_pinjam->translatedFormat('d M Y') }}</div>
                    <div class="d"><small>Jatuh tempo</small>{{ $p->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</div>
                    <div class="due">
                        @if ($nada === 'late')
                            <span class="late">Terlambat <b>{{ $telat }}</b> hari</span><br>
                            <span class="small muted">Denda saat ini Rp{{ number_format($denda, 0, ',', '.') }}. Lewat {{ $batas - $telat + 1 }} hari lagi dihitung sebesar harga buku (Rp{{ number_format($p->buku->harga_buku, 0, ',', '.') }}).</span>
                        @elseif ($sisa === 0)
                            <span class="warn">Jatuh tempo <b>hari ini</b></span>
                        @else
                            <span class="{{ $nada }}">Sisa <b>{{ $sisa }}</b> hari</span>
                        @endif
                        <div class="meter"><i class="{{ $nada === 'ok' ? '' : $nada }}" style="width: {{ $terpakai }}%"></i></div>
                    </div>
                    <div class="act">
                        <form method="post" action="{{ route('pinjaman.kembalikan', $p) }}"
                              onsubmit="return confirm({{ Js::from('Kembalikan “'.$p->buku->judul.'”?'.($denda > 0 ? ' Denda keterlambatan Rp'.number_format($denda, 0, ',', '.').'.' : '')) }})">
                            @csrf @method('patch')
                            <button class="btn {{ $nada === 'late' ? 'danger' : 'green' }} sm" type="submit">Kembalikan buku</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

<section class="section">
    <div class="section-head">
        <h2>Riwayat</h2>
        <span class="count">{{ $riwayat->count() }} catatan</span>
    </div>

    @if ($riwayat->isEmpty())
        <p class="muted">Belum ada buku yang selesai dipinjam.</p>
    @else
        <div class="table-wrap">
            <table class="records">
                <thead>
                    <tr><th>Buku</th><th>Dipinjam</th><th>Jatuh tempo</th><th>Kembali</th><th>Status</th><th class="num">Denda</th></tr>
                </thead>
                <tbody>
                @foreach ($riwayat as $p)
                    <tr>
                        <td>
                            <div class="row-book">
                                @include('partials.cover', ['buku' => $p->buku, 'size' => 'sm'])
                                <div><div class="t">{{ $p->buku->judul }}</div><div class="small muted">{{ $p->buku->penulis }}</div></div>
                            </div>
                        </td>
                        <td class="mono">{{ $p->tanggal_pinjam->format('d/m/Y') }}</td>
                        <td class="mono">{{ $p->tanggal_jatuh_tempo->format('d/m/Y') }}</td>
                        <td class="mono">{{ $p->tanggal_kembali?->format('d/m/Y') ?? '—' }}</td>
                        <td>@include('partials.stamp', ['status' => $p->status])</td>
                        <td class="num">
                            @if ($p->denda > 0)
                                @include('partials.rupiah', ['nilai' => $p->denda])<br>
                                <span @class(['pill', 'red' => $p->status_denda->value === 'belum_lunas', 'green' => $p->status_denda->value === 'lunas'])>{{ $p->status_denda->label() }}</span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
