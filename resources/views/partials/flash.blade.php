@if (session('status'))
    <div class="notice" role="status">{{ session('status') }}</div>
@endif
@if ($errors->has('peminjaman') || $errors->has('buku'))
    <div class="notice error" role="alert">{{ $errors->first('peminjaman') ?: $errors->first('buku') }}</div>
@endif
