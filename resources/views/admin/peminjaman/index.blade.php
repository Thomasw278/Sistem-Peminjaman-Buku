@extends('layouts.app')
@section('title', 'Peminjaman')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker">Transaksi</p>
        <h1>Buku besar peminjaman</h1>
        <p class="lead">Semua peminjaman anggota. Pinjaman yang masih berjalan selalu di atas, diurutkan dari jatuh tempo terdekat.</p>
    </div>
</header>

<div class="toolbar" style="padding-top:0">
    <div class="tabs">
        <a href="{{ route('admin.peminjaman.index', array_filter(['cari' => $cari])) }}" @class(['on' => ! $status && request('denda') !== 'belum_lunas'])>Semua <span class="mono">{{ $hitung->sum() }}</span></a>
        @foreach (\App\Enums\StatusPeminjaman::cases() as $s)
            <a href="{{ route('admin.peminjaman.index', array_filter(['status' => $s->value, 'cari' => $cari])) }}" @class(['on' => $status === $s])>{{ $s->label() }} <span class="mono">{{ $hitung[$s->value] ?? 0 }}</span></a>
        @endforeach
        <a href="{{ route('admin.peminjaman.index', ['denda' => 'belum_lunas']) }}" @class(['on' => request('denda') === 'belum_lunas'])>Denda belum lunas</a>
    </div>
    <form method="get" role="search" style="max-width:320px">
        @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
        <label class="sr-only" for="cari">Cari</label>
        <input id="cari" type="search" name="cari" value="{{ $cari }}" placeholder="Nama anggota atau judul…">
    </form>
</div>

@if ($peminjaman->isEmpty())
    <div class="empty"><h3>Tidak ada data</h3><p>Belum ada peminjaman dengan filter ini.</p></div>
@else
<div class="table-wrap">
    <table class="records">
        <thead>
            <tr><th>Buku</th><th>Anggota</th><th>Pinjam</th><th>Tempo</th><th>Kembali</th><th>Status</th><th class="num">Denda</th><th></th></tr>
        </thead>
        <tbody>
        @foreach ($peminjaman as $p)
            @php($telat = $p->sedangDipinjam() ? $p->hariTelat(today()) : 0)
            <tr>
                <td>
                    <div class="row-book">
                        @include('partials.cover', ['buku' => $p->buku, 'size' => 'sm'])
                        <div class="t">{{ $p->buku->judul }}</div>
                    </div>
                </td>
                <td>{{ $p->user->name }}<div class="small muted">{{ $p->user->no_hp ?: $p->user->email }}</div></td>
                <td class="mono">{{ $p->tanggal_pinjam->format('d/m/y') }}</td>
                <td class="mono">
                    {{ $p->tanggal_jatuh_tempo->format('d/m/y') }}
                    @if ($telat > 0)<div><span class="pill red">+{{ $telat }} hari</span></div>@endif
                </td>
                <td class="mono">{{ $p->tanggal_kembali?->format('d/m/y') ?? '—' }}</td>
                <td>@include('partials.stamp', ['status' => $p->status])</td>
                <td class="num">
                    @if ($p->sedangDipinjam())
                        @if ($telat > 0)<span class="small muted">±</span>@include('partials.rupiah', ['nilai' => $p->perkiraanDenda()])@else<span class="muted">—</span>@endif
                    @elseif ($p->denda > 0)
                        @include('partials.rupiah', ['nilai' => $p->denda])
                        <div><span @class(['pill', 'red' => $p->status_denda->value === 'belum_lunas', 'green' => $p->status_denda->value === 'lunas'])>{{ $p->status_denda->label() }}</span></div>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
                <td>
                    <div class="row-actions">
                        @if ($p->sedangDipinjam())
                            <form method="post" action="{{ route('pinjaman.kembalikan', $p) }}" onsubmit="return confirm({{ Js::from('Catat pengembalian “'.$p->buku->judul.'” oleh '.$p->user->name.'?') }})">
                                @csrf @method('patch')
                                <button class="btn green sm" type="submit">Terima kembali</button>
                            </form>
                        @elseif ($p->status_denda->value === 'belum_lunas')
                            <form method="post" action="{{ route('admin.peminjaman.lunasi', $p) }}" onsubmit="return confirm('Tandai denda ini sudah dibayar?')">
                                @csrf @method('patch')
                                <button class="btn ghost sm" type="submit">Tandai lunas</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $peminjaman->links() }}
@endif
@endsection
