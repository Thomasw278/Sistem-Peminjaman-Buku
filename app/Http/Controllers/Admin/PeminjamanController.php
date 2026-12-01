<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function __construct(private PeminjamanService $service) {}

    public function index(Request $request): View
    {
        $this->service->tandaiYangTidakDikembalikan();

        $status = StatusPeminjaman::tryFrom((string) $request->query('status'));
        $cari = trim((string) $request->query('cari'));

        $peminjaman = Peminjaman::with(['buku', 'user'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->query('denda') === 'belum_lunas', fn ($q) => $q->where('status_denda', StatusDenda::BelumLunas))
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))
                ->orWhereHas('buku', fn ($b) => $b->where('judul', 'like', "%{$cari}%"))))
            ->orderByRaw("CASE WHEN status = 'dipinjam' THEN 0 ELSE 1 END")
            ->orderBy('tanggal_jatuh_tempo')
            ->paginate(20)->withQueryString();

        return view('admin.peminjaman.index', [
            'peminjaman' => $peminjaman,
            'status' => $status,
            'cari' => $cari,
            'hitung' => Peminjaman::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status'),
        ]);
    }

    public function lunasi(Peminjaman $peminjaman): RedirectResponse
    {
        $this->authorize('lunasi', $peminjaman);
        $this->service->lunasi($peminjaman);

        return back()->with('status', "Denda {$peminjaman->user->name} untuk “{$peminjaman->buku->judul}” ditandai lunas.");
    }
}
