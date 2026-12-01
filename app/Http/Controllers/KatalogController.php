<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $kategori = $request->query('kategori');

        $buku = Buku::query()
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('judul', 'like', "%{$cari}%")
                ->orWhere('penulis', 'like', "%{$cari}%")))
            ->when(array_key_exists((string) $kategori, Buku::KATEGORI), fn ($q) => $q->where('kategori', $kategori))
            ->orderByDesc('stok')->orderBy('judul')
            ->paginate(12)->withQueryString();

        return view('katalog.index', [
            'buku' => $buku,
            'cari' => $cari,
            'kategori' => $kategori,
            'ringkasan' => [
                'judul' => Buku::count(),
                'eksemplar' => (int) Buku::sum('stok'),
            ],
        ]);
    }

    public function show(Buku $buku): View
    {
        return view('katalog.show', ['buku' => $buku]);
    }
}
