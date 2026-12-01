@extends('layouts.app')
@section('title', 'Profil')

@section('content')
<header class="page-head">
    <div>
        <p class="kicker">{{ $user->isAdmin() ? 'Petugas' : 'Anggota' }} sejak {{ $user->created_at->translatedFormat('F Y') }}</p>
        <h1>Profil</h1>
    </div>
</header>

<div class="form-layout">
    <form class="panel" method="post" action="{{ route('profil.update') }}" enctype="multipart/form-data">
        @csrf @method('put')

        <div style="display:flex;gap:20px;align-items:center;margin-bottom:26px">
            @include('partials.avatar', ['user' => $user, 'size' => 'lg'])
            <div class="field" style="margin:0">
                <label for="foto_profil">Foto profil</label>
                <input id="foto_profil" type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp">
                <span class="hint">JPG, PNG, atau WEBP, maksimal 2 MB.</span>
                @error('foto_profil')<span class="err">{{ $message }}</span>@enderror
                @if ($user->foto_profil)
                    <label class="check"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto sekarang</label>
                @endif
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="name">Nama</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                @error('name')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                @error('email')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="field">
            <label for="no_hp">No. HP</label>
            <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}">
            @error('no_hp')<span class="err">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat">{{ old('alamat', $user->alamat) }}</textarea>
            @error('alamat')<span class="err">{{ $message }}</span>@enderror
        </div>

        <p class="label" style="margin:10px 0 12px;padding-top:18px;border-top:1px solid var(--rule)">Ganti kata sandi <span class="muted" style="text-transform:none;letter-spacing:0;font-weight:400">— kosongkan jika tidak diganti</span></p>
        <div class="grid-2">
            <div class="field">
                <label for="password">Kata sandi baru</label>
                <input id="password" type="password" name="password" autocomplete="new-password">
                @error('password')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
            </div>
        </div>

        <div class="form-actions">
            <button class="btn" type="submit">Simpan profil</button>
        </div>
    </form>

    <aside class="aside-note">
        <h3>Disimpan di mana?</h3>
        <p>Foto profil disimpan di <code class="mono">storage/app/public/foto_profil</code>. Foto lama otomatis dihapus saat diganti.</p>
    </aside>
</div>
@endsection
