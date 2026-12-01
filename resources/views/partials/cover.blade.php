{{-- Sampul buku. Tanpa file cover, dibuatkan sampul tipografis berwarna stabil per judul. --}}
@if ($buku->coverUrl())
    <div class="cover {{ $size ?? '' }}"><img src="{{ $buku->coverUrl() }}" alt="Sampul {{ $buku->judul }}" loading="lazy"></div>
@else
    <div class="cover generated {{ $size ?? '' }}" style="background: {{ $buku->warnaSampul() }}" aria-hidden="true">
        <span class="t">{{ $buku->judul }}</span>
        <span class="a">{{ $buku->penulis }}</span>
    </div>
@endif
