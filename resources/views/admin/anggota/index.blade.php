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

    <div class="toolbar" style="padding-top:0">
        <x-pencarian target="hasil-anggota" placeholder="Nama atau email…" />
        <div class="tabs">
            <a href="{{ route('admin.anggota.index', array_filter(['cari' => $cari])) }}"
                @class(['on' => !$filter])>Semua</a>
            <a href="{{ route('admin.anggota.index', array_filter(['cari' => $cari, 'filter' => 'tunggakan'])) }}"
                @class(['on' => $filter === 'tunggakan'])>Punya tunggakan</a>
        </div>
    </div>

    <div id="hasil-anggota" aria-live="polite">
        @include('admin.anggota._hasil')
    </div>
@endsection
