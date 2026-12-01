<?php

namespace Database\Seeders;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use App\Models\Buku;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Dua folder upload di storage/app/public.
        Storage::disk('public')->makeDirectory('foto_profil');
        Storage::disk('public')->makeDirectory('cover_buku');

        $admin = User::factory()->admin()->create([
            'name' => 'Petugas Perpustakaan',
            'email' => 'admin@spbuku.test',
            'no_hp' => '081200000001',
        ]);

        $sari = User::factory()->create(['name' => 'Sari Wulandari', 'email' => 'sari@spbuku.test', 'no_hp' => '081234567890', 'alamat' => 'Jl. Kaliurang Km 5, Sleman']);
        $bima = User::factory()->create(['name' => 'Bima Prasetyo', 'email' => 'bima@spbuku.test', 'no_hp' => '085711223344']);
        $dewi = User::factory()->create(['name' => 'Dewi Anggraini', 'email' => 'dewi@spbuku.test']);

        $data = [
            ['fiksi', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 4, 89000, 'Kisah sepuluh anak Belitung dan guru-guru mereka di sekolah Muhammadiyah yang nyaris ditutup.'],
            ['fiksi', 'Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 1980, 3, 132000, 'Minke, pemuda pribumi terpelajar, di tengah masyarakat kolonial Hindia Belanda akhir abad ke-19.'],
            ['fiksi', 'Cantik Itu Luka', 'Eka Kurniawan', 'Gramedia Pustaka Utama', 2002, 2, 125000, null],
            ['fiksi', 'Ronggeng Dukuh Paruk', 'Ahmad Tohari', 'Gramedia Pustaka Utama', 1982, 2, 99000, 'Srintil, ronggeng dari dukuh kecil, dan perubahan zaman yang menyeret desanya.'],
            ['fiksi', 'Pulang', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2012, 1, 110000, null],
            ['fiksi', 'Hujan', 'Tere Liye', 'Gramedia Pustaka Utama', 2016, 5, 95000, null],
            ['fiksi', 'Perahu Kertas', 'Dee Lestari', 'Bentang Pustaka', 2009, 0, 105000, 'Kugy dan Keenan, dua anak muda yang mengejar mimpi masing-masing.'],
            ['nonfiksi', 'Filosofi Teras', 'Henry Manampiring', 'Kompas', 2018, 3, 98000, 'Pengantar filsafat Stoa untuk kehidupan sehari-hari.'],
            ['nonfiksi', 'Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'KPG', 2017, 2, 150000, null],
            ['nonfiksi', 'Atomic Habits', 'James Clear', 'Gramedia Pustaka Utama', 2019, 4, 108000, 'Perubahan kecil yang memberi hasil luar biasa.'],
            ['nonfiksi', 'Pemrograman Web dengan Laravel', 'Budi Raharjo', 'Informatika', 2023, 3, 120000, 'Membangun aplikasi web berbasis MVC dengan Laravel dari nol.'],
            ['nonfiksi', 'Basis Data Relasional', 'Fathansyah', 'Informatika', 2018, 2, 85000, 'Konsep ERD, normalisasi, dan SQL untuk mahasiswa.'],
        ];

        $buku = collect($data)->mapWithKeys(fn ($r) => [$r[1] => Buku::create([
            'kategori' => $r[0], 'judul' => $r[1], 'penulis' => $r[2], 'penerbit' => $r[3],
            'tahun_terbit' => $r[4], 'stok' => $r[5], 'harga_buku' => $r[6], 'deskripsi' => $r[7],
        ])]);

        $lama = config('peminjaman.lama_pinjam');
        $perHari = config('peminjaman.denda_per_hari');

        // [peminjam, judul, dipinjam N hari lalu, dikembalikan N hari lalu (null = masih dipinjam)]
        $riwayat = [
            [$sari, 'Bumi Manusia', 3, null],                 // aman, sisa 4 hari
            [$sari, 'Filosofi Teras', 6, null],               // jatuh tempo besok
            [$sari, 'Laskar Pelangi', 30, 22],                // kembali telat 1 hari, denda lunas
            [$bima, 'Atomic Habits', 12, null],               // telat 5 hari
            [$bima, 'Hujan', 20, 15],                         // kembali tepat waktu
            [$dewi, 'Basis Data Relasional', 25, null],       // telat 18 hari -> tidak dikembalikan
            [$dewi, 'Pemrograman Web dengan Laravel', 15, 2], // kembali telat 6 hari, belum lunas
        ];

        foreach ($riwayat as [$user, $judul, $pinjamLalu, $kembaliLalu]) {
            $b = $buku[$judul];
            $pinjam = today()->subDays($pinjamLalu);
            $tempo = $pinjam->copy()->addDays($lama);
            $kembali = $kembaliLalu === null ? null : today()->subDays($kembaliLalu);
            $telat = $kembali ? max(0, (int) $tempo->diffInDays($kembali, false)) : 0;

            $user->peminjaman()->create([
                'buku_id' => $b->id,
                'tanggal_pinjam' => $pinjam,
                'tanggal_jatuh_tempo' => $tempo,
                'tanggal_kembali' => $kembali,
                'status' => match (true) {
                    $kembali === null => StatusPeminjaman::Dipinjam,
                    $telat > 0 => StatusPeminjaman::DikembalikanTerlambat,
                    default => StatusPeminjaman::Dikembalikan,
                },
                'denda' => $telat * $perHari,
                'status_denda' => match (true) {
                    $telat === 0 => StatusDenda::TidakAda,
                    $judul === 'Laskar Pelangi' => StatusDenda::Lunas,
                    default => StatusDenda::BelumLunas,
                },
            ]);

            // Stok di atas adalah jumlah di rak; buku yang masih dipinjam tidak ikut dihitung.
        }

        // Tandai pinjaman yang sudah lewat batas sebagai tidak dikembalikan.
        app(\App\Services\PeminjamanService::class)->tandaiYangTidakDikembalikan();
    }
}
