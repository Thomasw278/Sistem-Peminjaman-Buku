<?php

namespace App\Http\Controllers;

use App\Enums\StatusDenda;
use App\Models\Buku;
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

        $semua = $request->user()->peminjaman()->with('buku')
            ->orderByRaw("CASE WHEN status = 'dipinjam' THEN 0 ELSE 1 END")
            ->orderBy('tanggal_jatuh_tempo')
            ->latest('id')
            ->get();

        return view('peminjaman.index', [
            'aktif' => $semua->filter->sedangDipinjam()->values(),
            'riwayat' => $semua->reject->sedangDipinjam()->values(),
            'tunggakan' => $semua->where('status_denda', StatusDenda::BelumLunas)->sum('denda'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Peminjaman::class);

        $user = $request->user();

        return view('peminjaman.create', [
            'bukuTersedia' => Buku::tersedia()->orderBy('judul')->get(),
            'jumlahAktif' => $user->peminjaman()->aktif()->count(),
            'adaTunggakan' => $user->peminjaman()->where('status_denda', StatusDenda::BelumLunas)->exists(),
            'dipilih' => $request->integer('buku') ?: old('buku_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Peminjaman::class);

        $data = $request->validate([
            'buku_id' => ['required', 'integer', 'exists:buku,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'buku_id.required' => 'Pilih buku yang akan dipinjam.',
        ]);

        $peminjaman = $this->service->pinjam($request->user(), (int) $data['buku_id'], $data['catatan'] ?? null);

        return redirect()->route('pinjaman.index')->with('status',
            "“{$peminjaman->buku->judul}” tercatat. Kembalikan paling lambat {$peminjaman->tanggal_jatuh_tempo->translatedFormat('j F Y')}.");
    }

    public function kembalikan(Peminjaman $peminjaman): RedirectResponse
    {
        $this->authorize('kembalikan', $peminjaman);

        $hasil = $this->service->kembalikan($peminjaman);

        $pesan = "“{$hasil->buku->judul}” dikembalikan.";
        if ($hasil->denda > 0) {
            $pesan .= ' Terlambat '.$hasil->hariTelat().' hari, denda Rp '.number_format($hasil->denda, 0, ',', '.').'.';
        }

        return back()->with('status', $pesan);
    }
}
