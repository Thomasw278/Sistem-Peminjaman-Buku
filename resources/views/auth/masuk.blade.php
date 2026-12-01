@extends('layouts.app')
@section('title', 'Masuk')

@section('bare')
<div class="auth">
    <aside class="side">
        <div>
            <h2>Selamat datang kembali di perpustakaan.</h2>
            <p>Masuk untuk melihat buku yang sedang kamu pinjam, tanggal jatuh tempo, dan mengembalikan buku.</p>
        </div>
        <div class="card-rule">Masa pinjam {{ config('peminjaman.lama_pinjam') }} hari · maks. {{ config('peminjaman.maks_pinjaman_aktif') }} buku sekaligus</div>
    </aside>

    <div class="form-side">
        <form method="post" action="{{ route('login') }}" novalidate>
            @csrf
            <h1>Masuk</h1>
            <p>Gunakan email yang terdaftar.</p>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus @class(['is-invalid' => $errors->has('email')])>
                @error('email')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
                @error('password')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
                <label class="check"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
            </div>
            <button class="btn" type="submit" style="width:100%">Masuk</button>

            <p class="switch">Belum jadi anggota? <a href="{{ route('daftar') }}">Daftar di sini</a></p>

            @if (app()->isLocal())
                <div class="demo">
                    Akun contoh (kata sandi <code>password</code>):<br>
                    <code>admin@spbuku.test</code> · <code>sari@spbuku.test</code>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
