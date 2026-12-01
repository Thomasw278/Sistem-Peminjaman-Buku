@extends('layouts.app')
@section('title', 'Anggota')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker">Data master</p>
        <h1>Anggota</h1>
        <p class="lead">Akun dengan peran peminjam. Anggota mendaftar sendiri lewat halaman daftar.</p>
    </div>
</header>

@if ($anggota->isEmpty())
    <div class="empty"><h3>Belum ada anggota</h3></div>
@else
<div class="table-wrap">
    <table class="records">
        <thead><tr><th>Anggota</th><th>Kontak</th><th>Bergabung</th><th class="num">Sedang pinjam</th><th class="num">Total pinjam</th><th class="num">Tunggakan</th></tr></thead>
        <tbody>
        @foreach ($anggota as $a)
            <tr>
                <td><div class="row-book">@include('partials.avatar', ['user' => $a])<span class="t">{{ $a->name }}</span></div></td>
                <td class="small">{{ $a->email }}<div class="muted">{{ $a->no_hp ?: '—' }}</div></td>
                <td class="mono">{{ $a->created_at->format('d/m/Y') }}</td>
                <td class="num mono">{{ $a->sedang_pinjam }}</td>
                <td class="num mono">{{ $a->total_pinjam }}</td>
                <td class="num">@if ($a->tunggakan > 0)<span style="color:var(--red)">@include('partials.rupiah', ['nilai' => $a->tunggakan])</span>@else<span class="muted">—</span>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $anggota->links() }}
@endif
@endsection
