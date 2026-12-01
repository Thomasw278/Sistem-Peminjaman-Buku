<?php

namespace App\Services;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    /**
     * Mencatat peminjaman baru dan mengurangi stok buku sebanyak 1.
     * Baris buku dikunci agar dua permintaan bersamaan tidak membuat stok minus.
     */
    public function pinjam(User $user, int $bukuId, ?string $catatan = null): Peminjaman
    {
        $this->tandaiYangTidakDikembalikan();

        return DB::transaction(function () use ($user, $bukuId, $catatan) {
            $buku = Buku::whereKey($bukuId)->lockForUpdate()->first();

            if (! $buku || $buku->stok < 1) {
                $this->tolak('Stok buku ini sudah habis. Pilih buku lain.');
            }

            $aktif = $user->peminjaman()->aktif()->get();

            if ($aktif->count() >= config('peminjaman.maks_pinjaman_aktif')) {
                $this->tolak('Kamu sudah meminjam '.$aktif->count().' buku. Kembalikan salah satu dulu.');
            }

            if ($aktif->contains('buku_id', $buku->id)) {
                $this->tolak('Kamu masih meminjam buku ini.');
            }

            $tunggakan = $user->peminjaman()->where('status_denda', StatusDenda::BelumLunas)->exists();
            if ($tunggakan) {
                $this->tolak('Masih ada denda yang belum lunas. Selesaikan di petugas perpustakaan dulu.');
            }

            $buku->decrement('stok');

            return $user->peminjaman()->create([
                'buku_id' => $buku->id,
                'tanggal_pinjam' => today(),
                'tanggal_jatuh_tempo' => today()->addDays(config('peminjaman.lama_pinjam')),
                'status' => StatusPeminjaman::Dipinjam,
                'status_denda' => StatusDenda::TidakAda,
                'catatan' => $catatan,
            ]);
        });
    }

    /**
     * Mengembalikan buku: stok +1, lalu status & denda ditentukan dari keterlambatan.
     *  - tepat waktu            -> dikembalikan, denda 0
     *  - telat 1..batas_hilang  -> dikembalikan_terlambat, denda harian
     */
    public function kembalikan(Peminjaman $peminjaman): Peminjaman
    {
        $this->tandaiYangTidakDikembalikan();

        return DB::transaction(function () use ($peminjaman) {
            $peminjaman = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ($peminjaman->status === StatusPeminjaman::TidakDikembalikan) {
                $this->tolak('Peminjaman ini sudah lewat '.config('peminjaman.batas_hilang')
                    .' hari dari jatuh tempo dan dianggap tidak dikembalikan. Denda sebesar harga buku berlaku.');
            }

            if (! $peminjaman->sedangDipinjam()) {
                $this->tolak('Buku ini sudah dikembalikan.');
            }

            $hariIni = today();
            $telat = $peminjaman->hariTelat($hariIni);
            $denda = $telat * (int) config('peminjaman.denda_per_hari');

            $peminjaman->update([
                'tanggal_kembali' => $hariIni,
                'status' => $telat > 0 ? StatusPeminjaman::DikembalikanTerlambat : StatusPeminjaman::Dikembalikan,
                'denda' => $denda,
                'status_denda' => $denda > 0 ? StatusDenda::BelumLunas : StatusDenda::TidakAda,
            ]);

            Buku::whereKey($peminjaman->buku_id)->increment('stok');

            return $peminjaman->fresh(['buku', 'user']);
        });
    }

    /**
     * Peminjaman yang lewat lebih dari batas_hilang hari setelah jatuh tempo
     * dianggap tidak dikembalikan: denda = harga buku, stok tidak dikembalikan.
     * Dipanggil sebelum halaman peminjaman ditampilkan dan oleh scheduler harian.
     */
    public function tandaiYangTidakDikembalikan(): int
    {
        $batas = today()->subDays(config('peminjaman.batas_hilang'));

        $daftar = Peminjaman::aktif()
            ->whereDate('tanggal_jatuh_tempo', '<', $batas)
            ->with('buku:id,harga_buku')
            ->get();

        foreach ($daftar as $peminjaman) {
            $peminjaman->update([
                'status' => StatusPeminjaman::TidakDikembalikan,
                'denda' => $peminjaman->buku->harga_buku,
                'status_denda' => StatusDenda::BelumLunas,
            ]);
        }

        return $daftar->count();
    }

    public function lunasi(Peminjaman $peminjaman): void
    {
        if ($peminjaman->status_denda !== StatusDenda::BelumLunas) {
            $this->tolak('Peminjaman ini tidak punya denda yang perlu dilunasi.');
        }

        $peminjaman->update(['status_denda' => StatusDenda::Lunas]);
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['peminjaman' => $pesan]);
    }
}
