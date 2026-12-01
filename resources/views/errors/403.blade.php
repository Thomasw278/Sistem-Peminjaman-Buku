@extends('layouts.app')
@section('title', 'Tidak diizinkan')

@section('content')
<div class="empty" style="margin-top:40px">
    <h3>Halaman ini bukan untukmu</h3>
    <p>{{ $exception->getMessage() ?: 'Akunmu tidak punya akses ke halaman ini.' }}</p>
    <a class="btn ghost" href="{{ route('katalog.index') }}">Ke katalog</a>
</div>
@endsection
