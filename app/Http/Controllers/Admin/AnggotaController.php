<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusDenda;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggotaController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $filter = $request->query('filter');

        $anggota = User::where('role', User::ROLE_PEMINJAM)
            ->when($cari !== '', fn($q) => $q->where(fn($q) => $q
                ->where('name', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")))
            ->when($filter === 'tunggakan', fn($q) => $q
                ->whereHas('peminjaman', fn($p) => $p->where('status_denda', StatusDenda::BelumLunas)))
            ->withCount([
                'peminjaman as total_pinjam',
                'peminjaman as sedang_pinjam' => fn($q) => $q->aktif(),
            ])
            ->withSum(['peminjaman as tunggakan' => fn($q) => $q->where('status_denda', StatusDenda::BelumLunas)], 'denda')
            ->orderBy('name')->paginate(20)->withQueryString();

        if ($request->ajax()) {
            return view('admin.anggota._hasil', compact('anggota', 'cari', 'filter'));
        }

        return view('admin.anggota.index', compact('anggota', 'cari', 'filter'));
    }

    public function riwayat($id): View
    {
        $anggota = User::where('role', User::ROLE_PEMINJAM)
            ->findOrFail($id);

        $riwayat = $anggota->peminjaman()
            ->with('buku')
            ->orderByDesc('tanggal_pinjam')
            ->paginate(15);

        return view('admin.anggota.riwayat', compact(
            'anggota',
            'riwayat'
        ));
    }
}
