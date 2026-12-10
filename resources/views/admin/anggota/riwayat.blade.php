@extends('layouts.app')
@section('title', 'Riwayat Peminjaman')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker">Data master</p>
        <h1>Riwayat peminjaman</h1>
        <p class="lead">Riwayat peminjaman {{ $anggota->name }} ({{ $anggota->email }}).</p>
    </div>
    <a class="btn ghost" href="{{ route('admin.anggota.index') }}">Kembali</a>
</header>

@if ($riwayat->isEmpty())
    <div class="empty">
        <h3>Belum ada riwayat</h3>
        <p>Anggota ini belum pernah meminjam buku.</p>
        <a class="btn ghost" href="{{ route('admin.anggota.index') }}">Kembali ke daftar anggota</a>
    </div>
@else
<div class="table-wrap">
    <p class="small muted" style="margin-bottom:10px">{{ $riwayat->total() }} catatan peminjaman</p>
    <table class="records">
        <thead>
            <tr>
                <th>Buku</th>
                <th>Pinjam</th>
                <th>Jatuh tempo</th>
                <th>Kembali</th>
                <th>Status</th>
                <th class="num">Denda</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($riwayat as $p)
            @php($telat = $p->sedangDipinjam() ? $p->hariTelat(today()) : 0)
            <tr>
                <td>
                    <div class="row-book">
                        @if ($p->buku)
                            @include('partials.cover', ['buku' => $p->buku, 'size' => 'sm'])
                        @endif
                        <div class="t">{{ $p->buku?->judul ?? 'Buku dihapus' }}</div>
                    </div>
                </td>
                <td class="mono">{{ $p->tanggal_pinjam?->format('d/m/y') ?? '—' }}</td>
                <td class="mono">
                    {{ $p->tanggal_jatuh_tempo?->format('d/m/y') ?? '—' }}
                    @if ($telat > 0)
                        <div><span class="pill red">+{{ $telat }} hari</span></div>
                    @endif
                </td>
                <td class="mono">{{ $p->tanggal_kembali?->format('d/m/y') ?? '—' }}</td>
                <td>@include('partials.stamp', ['status' => $p->status])</td>
                <td class="num">
                    @if ($p->sedangDipinjam())
                        @if ($telat > 0)
                            <span class="small muted">±</span>@include('partials.rupiah', ['nilai' => $p->perkiraanDenda()])
                        @else
                            <span class="muted">—</span>
                        @endif
                    @elseif ($p->denda > 0)
                        @include('partials.rupiah', ['nilai' => $p->denda])
                        <div>
                            <span @class(['pill', 'red' => $p->status_denda->value === 'belum_lunas', 'green' => $p->status_denda->value === 'lunas'])>
                                {{ $p->status_denda->label() }}
                            </span>
                        </div>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
{{ $riwayat->links() }}
@endif
@endsection