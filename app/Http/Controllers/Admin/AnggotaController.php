<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusDenda;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

class AnggotaController extends Controller
{
    public function index(): View
    {
        return view('admin.anggota.index', [
            'anggota' => User::where('role', User::ROLE_PEMINJAM)
                ->withCount([
                    'peminjaman as total_pinjam',
                    'peminjaman as sedang_pinjam' => fn ($q) => $q->aktif(),
                ])
                ->withSum(['peminjaman as tunggakan' => fn ($q) => $q->where('status_denda', StatusDenda::BelumLunas)], 'denda')
                ->orderBy('name')->paginate(20),
        ]);
    }
}
