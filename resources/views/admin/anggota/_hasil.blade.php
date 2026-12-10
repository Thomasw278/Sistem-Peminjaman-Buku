@if ($anggota->isEmpty())
    <div class="empty">
        <h3>{{ $cari || $filter ? 'Tidak ada anggota yang cocok' : 'Belum ada anggota' }}</h3>
        <p>{{ $cari || $filter ? 'Coba kata kunci lain atau hapus filter.' : 'Anggota mendaftar sendiri lewat halaman daftar.' }}
        </p>
        @if ($cari || $filter)
            <a class="btn ghost" href="{{ route('admin.anggota.index') }}">Tampilkan semua</a>
        @endif
    </div>
@else
    <div class="table-wrap">
        <p class="small muted" style="margin-bottom:10px">{{ $anggota->total() }}
            anggota{{ $cari ? ' cocok dengan “' . $cari . '”' : '' }}</p>
        <table class="records">
            <thead>
                <tr>
                    <th>Anggota</th>
                    <th>Kontak</th>
                    <th>Bergabung</th>
                    <th class="num">Sedang pinjam</th>
                    <th class="num">Total pinjam</th>
                    <th class="num">Tunggakan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($anggota as $a)
                    <tr>
                        <td>
                            <div class="row-book">
                                @include('partials.avatar', ['user' => $a])
                                <a href="{{ route('admin.anggota.riwayat', $a->getKey()) }}" class="t">
                                    {{ $a->name }}
                                </a>
                            </div>
                        </td>
                        <td class="small">{{ $a->email }}
                            <div class="muted">{{ $a->no_hp ?: '—' }}</div>
                        </td>
                        <td class="mono">{{ $a->created_at->format('d/m/Y') }}</td>
                        <td class="num mono">{{ $a->sedang_pinjam }}</td>
                        <td class="num mono">{{ $a->total_pinjam }}</td>
                        <td class="num">
                            @if ($a->tunggakan > 0)
                                <span
                            style="color:var(--red)">@include('partials.rupiah', ['nilai' => $a->tunggakan])</span>@else<span
                                    class="muted">—</span>
                                @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $anggota->links() }}
@endif