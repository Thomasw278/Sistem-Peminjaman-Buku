<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        return view('admin.buku.index', [
            'buku' => Buku::withCount(['peminjaman as sedang_dipinjam' => fn ($q) => $q->aktif()])
                ->when($cari !== '', fn ($q) => $q->where('judul', 'like', "%{$cari}%")->orWhere('penulis', 'like', "%{$cari}%"))
                ->orderBy('judul')->paginate(15)->withQueryString(),
            'cari' => $cari,
        ]);
    }

    public function create(): View
    {
        return view('admin.buku.form', ['buku' => new Buku(['kategori' => 'fiksi', 'stok' => 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['cover'] = $request->file('cover')?->store('cover_buku', 'public');

        $buku = Buku::create($data);

        return redirect()->route('admin.buku.index')->with('status', "“{$buku->judul}” ditambahkan ke koleksi.");
    }

    public function edit(Buku $buku): View
    {
        return view('admin.buku.form', ['buku' => $buku]);
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $data = $this->validasi($request);

        if ($request->hasFile('cover') || $request->boolean('hapus_cover')) {
            if ($buku->cover) {
                Storage::disk('public')->delete($buku->cover);
            }
            $data['cover'] = $request->file('cover')?->store('cover_buku', 'public');
        } else {
            unset($data['cover']);
        }

        $buku->update($data);

        return redirect()->route('admin.buku.index')->with('status', "Perubahan pada “{$buku->judul}” disimpan.");
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        if ($buku->peminjaman()->exists()) {
            return back()->withErrors(['buku' => "“{$buku->judul}” punya riwayat peminjaman, jadi tidak bisa dihapus. Ubah stoknya menjadi 0 bila buku ditarik."]);
        }

        if ($buku->cover) {
            Storage::disk('public')->delete($buku->cover);
        }
        $buku->delete();

        return redirect()->route('admin.buku.index')->with('status', "“{$buku->judul}” dihapus.");
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['required', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(Buku::KATEGORI))],
            'tahun_terbit' => ['nullable', 'integer', 'min:1901', 'max:'.(now()->year + 1)],
            'stok' => ['required', 'integer', 'min:0', 'max:9999'],
            'harga_buku' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_cover' => ['nullable', 'boolean'],
        ]);
        unset($data['hapus_cover']);

        return $data;
    }
}
