@if ($user->fotoUrl())
    <img class="avatar {{ $size ?? '' }}" src="{{ $user->fotoUrl() }}" alt="Foto {{ $user->name }}">
@else
    <span class="avatar {{ $size ?? '' }}" aria-hidden="true">{{ $user->inisial() }}</span>
@endif
