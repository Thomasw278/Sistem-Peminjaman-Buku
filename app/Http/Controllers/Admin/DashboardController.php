<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\PeminjamanService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(PeminjamanService $service): View
    {
        $service->tandaiYangTidakDikembalikan();

        return view('admin.dashboard', [
            'angka' => [
                'judul' => Buku::count(),
                'eksemplar' => (int) Buku::sum('stok'),
                'dipinjam' => Peminjaman::aktif()->count(),
                'peminjam' => User::where('role', User::ROLE_PEMINJAM)->count(),
                'tunggakan' => (int) Peminjaman::where('status_denda', StatusDenda::BelumLunas)->sum('denda'),
            ],
            'lewatTempo' => Peminjaman::aktif()->with(['buku', 'user'])
                ->whereDate('tanggal_jatuh_tempo', '<', today())
                ->orderBy('tanggal_jatuh_tempo')->get(),
            'hilang' => Peminjaman::where('status', StatusPeminjaman::TidakDikembalikan)
                ->where('status_denda', StatusDenda::BelumLunas)->with(['buku', 'user'])->get(),
            'terbaru' => Peminjaman::with(['buku', 'user'])->latest('id')->limit(6)->get(),
            'stokHabis' => Buku::where('stok', 0)->orderBy('judul')->get(),
        ]);
    }
}
