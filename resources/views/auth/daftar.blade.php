@extends('layouts.app')
@section('title', 'Daftar anggota')

@section('bare')
<div class="auth">
    <aside class="side">
        <div>
            <h2>Satu kartu anggota untuk semua koleksi.</h2>
            <p>Setelah mendaftar kamu bisa langsung meminjam buku yang stoknya tersedia, lalu mengembalikannya dari halaman pinjaman.</p>
        </div>
        <div class="card-rule">Terlambat 1–{{ config('peminjaman.batas_hilang') }} hari: Rp{{ number_format(config('peminjaman.denda_per_hari'), 0, ',', '.') }}/hari · lebih dari itu: sebesar harga buku</div>
    </aside>

    <div class="form-side">
        <form method="post" action="{{ route('daftar') }}" novalidate>
            @csrf
            <h1>Daftar anggota</h1>
            <p>Isi data diri singkat.</p>

            <div class="field">
                <label for="name">Nama lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus @class(['is-invalid' => $errors->has('name')])>
                @error('name')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required @class(['is-invalid' => $errors->has('email')])>
                @error('email')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="no_hp">No. HP <span class="muted" style="text-transform:none;letter-spacing:0;font-weight:400">(opsional)</span></label>
                <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp') }}">
                @error('no_hp')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required @class(['is-invalid' => $errors->has('password')])>
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                </div>
            </div>
            @error('password')<p class="err small" style="color:var(--red);margin:-8px 0 16px">{{ $message }}</p>@enderror

            <button class="btn" type="submit" style="width:100%">Buat akun</button>
            <p class="switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </form>
    </div>
</div>
@endsection
