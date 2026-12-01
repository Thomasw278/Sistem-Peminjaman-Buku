{{-- Pencarian live tanpa reload.
     Param: target (id elemen hasil), name, placeholder, button.
     Parameter query lain (filter, status, kategori, denda) ikut dipertahankan. --}}
@props([
    'target',
    'name' => 'cari',
    'placeholder' => 'Cari…',
    'button' => 'Cari',
])

@php
    $id = 'pencarian-'.$target;
    $idForm = $id.'-form';
    $params = collect(request()->except($name, 'page'))->filter(fn ($nilai) => is_scalar($nilai) && $nilai !== '');
@endphp

<form id="{{ $idForm }}" method="get" action="{{ url()->current() }}" role="search" {{ $attributes }}>
    <label class="sr-only" for="{{ $id }}">{{ $placeholder }}</label>
    <input id="{{ $id }}" type="search" name="{{ $name }}"
           value="{{ request($name) }}" placeholder="{{ $placeholder }}" autocomplete="off">

    @foreach ($params as $kunci => $nilai)
        <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
    @endforeach

    <button class="btn ghost" type="submit">{{ $button }}</button>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById(@json($idForm));
    const input = document.getElementById(@json($id));
    const hasil = document.getElementById(@json($target));
    if (! form || ! input || ! hasil) return;

    let timer;

    const urlSekarang = () => {
        const url = new URL(window.location.href);
        new URLSearchParams(new FormData(form)).forEach((v, k) =>
            v ? url.searchParams.set(k, v) : url.searchParams.delete(k));
        url.searchParams.delete('page');
        return url;
    };

    const cari = (segera) => {
        clearTimeout(timer);
        const url = urlSekarang();
        history.replaceState(null, '', url);

        const jalan = async () => {
            const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (! resp.ok) return;

            const html = await resp.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const baru = doc.getElementById(@json($target));
            hasil.innerHTML = baru ? baru.innerHTML : html;
        };

        if (segera) return jalan();
        timer = setTimeout(jalan, 300);
    };

    input.addEventListener('input', () => cari(input.value === ''));
    input.addEventListener('search', () => cari(true));
});
</script>
