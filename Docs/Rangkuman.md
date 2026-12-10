# Rangkuman Project SPBuku

SPBuku adalah aplikasi perpustakaan mini berbasis web: pengunjung melihat katalog, anggota meminjam dan mengembalikan buku, petugas (admin) mengelola koleksi, transaksi, dan denda.

- **Teknologi:** PHP 8.2+, Laravel 12, Blade, Eloquent, CSS biasa (`public/css/app.css`), JavaScript vanilla.
- **Arsitektur:** MVC, ditambah satu service layer untuk aturan peminjaman (`app/Services/PeminjamanService.php`).
- **Bahasa dan zona waktu:** Indonesia (`APP_LOCALE=id`), `Asia/Jakarta`.
- **Catatan frontend:** Vite dan Tailwind terpasang tetapi tidak dipakai. Ubah tampilan di `public/css/app.css`, bukan `resources/css/app.css`.

## 1. Struktur folder penting

| Lokasi | Isi |
|---|---|
| `routes/web.php` | Semua URL dan hak aksesnya |
| `routes/console.php` | Perintah `peminjaman:sinkron` dan jadwalnya |
| `app/Http/Controllers/` | Pengendali halaman publik, anggota, profil |
| `app/Http/Controllers/Admin/` | Pengendali halaman petugas |
| `app/Http/Controllers/Auth/` | Daftar, masuk, keluar |
| `app/Services/PeminjamanService.php` | Logika pinjam, kembali, denda, lunas |
| `app/Models/` | `User`, `Buku`, `Peminjaman` |
| `app/Enums/` | `StatusPeminjaman`, `StatusDenda` |
| `app/Policies/PeminjamanPolicy.php` | Otorisasi per data peminjaman |
| `app/Http/Middleware/EnsureRole.php` | Otorisasi per peran |
| `bootstrap/app.php` | Alias middleware `role`, redirect tamu dan user |
| `config/peminjaman.php` | Angka aturan pinjam |
| `resources/views/` | Tampilan Blade |
| `database/` | Migrasi, seeder, factory |
| `tests/Feature/` | Pengujian otomatis |

## 2. Database

**`users`**: `name`, `email` (unik), `password` (di-hash), `role` (`admin`/`peminjam`, default `peminjam`), `foto_profil`, `no_hp`, `alamat`.

**`buku`**: `kategori` (`fiksi`/`nonfiksi`), `judul`, `penulis`, `penerbit`, `cover`, `tahun_terbit`, `stok`, `harga_buku`, `deskripsi`. `stok` berarti jumlah eksemplar di rak saat ini.

**`peminjaman`**: `user_id`, `buku_id`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `status`, `denda`, `status_denda`, `catatan`.

Relasi: satu user punya banyak peminjaman, satu buku punya banyak peminjaman. Foreign key memakai `restrictOnDelete`, sehingga data yang punya riwayat tidak bisa dihapus.

- Status peminjaman: `dipinjam`, `dikembalikan`, `dikembalikan_terlambat`, `tidak_dikembalikan`.
- Status denda: `tidak_ada`, `belum_lunas`, `lunas`.

## 3. Otentikasi (siapa kamu)

File: `app/Http/Controllers/Auth/AuthController.php`, view `resources/views/auth/masuk.blade.php` dan `daftar.blade.php`.

| Fitur | URL | Cara kerja |
|---|---|---|
| Daftar | `GET/POST /daftar` | Validasi nama, email unik, no HP opsional, password minimal 8 dan dikonfirmasi. Pendaftar selalu `peminjam`, lalu langsung login. |
| Masuk | `GET/POST /masuk` | `Auth::attempt`, opsi "Ingat saya", sesi diregenerasi. Dibatasi 6 percobaan per menit (`throttle:6,1`). |
| Keluar | `POST /keluar` | Logout, sesi dihapus, token CSRF baru. |

Setelah masuk: admin ke `/admin`, anggota ke `/pinjaman` (atau halaman yang tadi dituju). Fitur lupa password dan verifikasi email **tidak ada**.

## 4. Otorisasi (boleh melakukan apa)

Tiga lapis:

1. **Middleware bawaan** `guest` dan `auth` di `routes/web.php:15` dan `:22`.
2. **Middleware peran** `role:admin` dan `role:peminjam` (`app/Http/Middleware/EnsureRole.php`). Salah peran menghasilkan halaman 403 (`resources/views/errors/403.blade.php`).
3. **Policy** `app/Policies/PeminjamanPolicy.php`:
   - `create`: hanya non-admin.
   - `kembalikan`: pemilik pinjaman atau admin.
   - `lunasi`: hanya admin.

Pengaman tambahan: `role` tidak ada di `$fillable` model `User`, jadi tidak bisa disisipkan lewat form.

| Aksi | Pengunjung | Anggota | Petugas |
|---|---|---|---|
| Lihat katalog dan detail | ya | ya | ya |
| Daftar dan masuk | ya | - | - |
| Edit profil | tidak | ya | ya |
| Pinjam buku | tidak | ya | tidak |
| Kembalikan buku | tidak | milik sendiri | semua |
| Lunasi denda, kelola buku, lihat anggota | tidak | tidak | ya |

## 5. Halaman pengunjung (tanpa login)

Controller: `app/Http/Controllers/KatalogController.php`.

**Katalog `/`** (`resources/views/katalog/index.blade.php`)
- Ringkasan jumlah judul dan eksemplar tersedia.
- Cari judul atau penulis secara langsung, tanpa reload.
- Tab kategori: Semua, Fiksi, Nonfiksi.
- Urutan: stok terbanyak dulu, lalu judul. 12 buku per halaman.

**Detail buku `/buku/{id}`** (`resources/views/katalog/show.blade.php`)
- Sampul, penulis, penerbit, tahun, stok, harga, deskripsi.
- Tombol menyesuaikan pengguna: tamu "Masuk untuk meminjam", anggota "Pinjam buku ini" atau "Stok habis", admin "Ubah data buku".

## 6. Fitur utama

### 6.1 Aturan peminjaman (`config/peminjaman.php`)

| Aturan | Nilai bawaan | Variabel `.env` |
|---|---|---|
| Lama pinjam | 7 hari | `PINJAM_LAMA_HARI` |
| Denda per hari | Rp1.000 | `PINJAM_DENDA_PER_HARI` |
| Batas dianggap hilang | 14 hari setelah jatuh tempo | `PINJAM_BATAS_HILANG_HARI` |
| Maksimal pinjaman aktif | 3 buku | `PINJAM_MAKS_AKTIF` |

### 6.2 Meminjam buku

- Alur: `GET /pinjaman/baru` lalu `POST /pinjaman`.
- Kode: `PeminjamanController::create` dan `store`, lalu `PeminjamanService::pinjam` (baris 19).
- View: `resources/views/peminjaman/create.blade.php` (dropdown per kategori, hanya stok > 0, pratinjau buku dengan JavaScript, catatan opsional maks. 500 karakter).
- Ditolak bila: stok habis, sudah 3 pinjaman aktif, judul yang sama masih dipinjam, atau ada denda belum lunas.
- Berhasil: stok berkurang 1, jatuh tempo = hari ini + 7.
- Transaksi database dengan `lockForUpdate` pada baris buku mencegah stok minus.

### 6.3 Mengembalikan buku

- Alur: `PATCH /pinjaman/{id}/kembalikan`, dipakai anggota dan admin.
- Kode: `PeminjamanService::kembalikan` (baris 63).
- Tepat waktu: status `dikembalikan`, denda 0.
- Telat 1 sampai 14 hari: status `dikembalikan_terlambat`, denda = hari telat x Rp1.000, `belum_lunas`.
- Stok bertambah 1.

### 6.4 Buku tidak dikembalikan

- Kode: `PeminjamanService::tandaiYangTidakDikembalikan` (baris 101).
- Telat lebih dari 14 hari: status `tidak_dikembalikan`, denda = harga buku, stok tidak kembali, tidak bisa dikembalikan lagi.
- Halaman riwayat anggota **tidak** memanggilnya, sehingga status di sana bisa belum diperbarui.
- Dipanggil saat halaman pinjaman, dashboard, atau peminjaman admin dibuka, saat pinjam/kembali, dan terjadwal tiap 00:10 (`routes/console.php`). Jadwal butuh `php artisan schedule:work` atau cron.

### 6.5 Pelunasan denda

- Hanya admin: `PATCH /admin/peminjaman/{id}/lunas`.
- Kode: `Admin\PeminjamanController::lunasi`, `PeminjamanService::lunasi` (baris 121).
- Hanya mengubah `belum_lunas` menjadi `lunas`. Pembayaran dilakukan di luar aplikasi.

### 6.6 Pinjaman saya (`/pinjaman`)

View `resources/views/peminjaman/index.blade.php`: indikator slot (x/3), peringatan tunggakan, daftar aktif dengan sisa hari, bilah progres, perkiraan denda, tombol Kembalikan dengan konfirmasi, dan tabel riwayat. Perhitungan hari dan denda ada di `app/Models/Peminjaman.php` (`hariTelat` baris 64, `sisaHari` 73, `perkiraanDenda` 79).

### 6.7 Halaman petugas (prefix `/admin`)

| Halaman | Controller | View | Fungsi |
|---|---|---|---|
| Ringkasan `/admin` | `Admin/DashboardController` | `admin/dashboard` | Angka judul, eksemplar, dipinjam, anggota, tunggakan; daftar lewat tempo, tidak dikembalikan, 6 aktivitas terbaru, stok habis |
| Koleksi `/admin/buku` | `Admin/BukuController` | `admin/buku/index`, `form` | CRUD buku, upload sampul, cari, 15 per halaman |
| Peminjaman `/admin/peminjaman` | `Admin/PeminjamanController` | `admin/peminjaman/index` | Filter status dan denda belum lunas, cari nama/judul, terima kembali, tandai lunas, 20 per halaman |
| Anggota `/admin/anggota` | `Admin/AnggotaController` | `admin/anggota/index`, `_hasil` | Cari nama/email, filter tunggakan, jumlah pinjam, 20 per halaman (hanya lihat). Klik nama untuk membuka riwayat |
| Riwayat anggota `/admin/anggota/{id}/riwayat` | `Admin/AnggotaController::riwayat` | `admin/anggota/riwayat` | Semua peminjaman satu anggota: tanggal, status, denda; terbaru dulu, 15 per halaman (hanya lihat) |

Aturan CRUD buku: validasi di `Admin/BukuController::validasi` (baris 79). Buku dengan riwayat peminjaman tidak bisa dihapus. Sampul lama dihapus saat diganti.

## 7. Fitur pendukung

| Fitur | Letak |
|---|---|
| Edit profil, ganti password, upload/hapus foto (maks. 2 MB) | `ProfilController`, `profil/edit.blade.php` |
| Pencarian langsung (jeda 300 ms, `fetch`) | `components/pencarian.blade.php` |
| Layout, menu per peran, footer aturan | `layouts/app.blade.php` |
| Pesan sukses dan error | `partials/flash.blade.php` |
| Sampul otomatis bila tanpa gambar | `partials/cover.blade.php`, `Buku::warnaSampul` |
| Avatar inisial | `partials/avatar.blade.php`, `User::inisial` |
| Label dan warna status | `partials/stamp.blade.php`, `app/Enums/` |
| Format rupiah | `partials/rupiah.blade.php` |
| Paginasi kustom | `vendor/pagination/spbuku.blade.php`, `AppServiceProvider` |
| Data contoh: 12 buku, 7 peminjaman, 4 akun | `database/seeders/DatabaseSeeder.php` |
| Pengujian | `tests/Feature/PeminjamanTest.php`, `AnggotaAdminTest.php` |

## 8. Panduan live coding: ubah apa, di mana

| Permintaan | Yang diubah |
|---|---|
| Lama pinjam, denda, batas hilang, maks. pinjam | `.env` atau `config/peminjaman.php`, lalu `php artisan config:clear` |
| Syarat boleh meminjam | `PeminjamanService::pinjam` (baris 19-55). Untuk menonaktifkan tombol, juga `PeminjamanController::create` dan `peminjaman/create.blade.php` |
| Rumus denda | `PeminjamanService::kembalikan` **dan** `Peminjaman::perkiraanDenda`. Keduanya harus sama |
| Jumlah data per halaman | `paginate(...)` di `KatalogController:22`, `Admin/BukuController:22`, `Admin/PeminjamanController:33`, `Admin/AnggotaController:29`; riwayat anggota di `:46` |
| Urutan riwayat anggota | `orderByDesc('tanggal_pinjam')` di `Admin/AnggotaController::riwayat` (baris 38) |
| Urutan katalog | `KatalogController:21` (`orderByDesc('stok')->orderBy('judul')`) |
| Cari juga berdasarkan penerbit | Tambah `orWhere('penerbit', ...)` di `KatalogController:19`, ubah placeholder di `katalog/index.blade.php` |
| Jeda pencarian | Angka `300` di `components/pencarian.blade.php` |
| Panjang minimal password | `Password::min(8)` di `AuthController::daftar` dan `ProfilController::update` |
| Batas percobaan login | `routes/web.php:17` |
| Ukuran atau tipe file upload | `Admin/BukuController:90`, `ProfilController:28`, teks petunjuk di view |
| Warna dan font | Variabel `:root` di `public/css/app.css` |
| Menu navigasi | `layouts/app.blade.php` |
| Label status | `app/Enums/StatusPeminjaman.php`, `StatusDenda.php` |
| Angka baru di dashboard | `Admin/DashboardController` (array `angka`) dan `admin/dashboard.blade.php` |
| Hak akses halaman | `routes/web.php` dan `PeminjamanPolicy` |

### Resep: tambah kolom pada buku (contoh `isbn`)

1. `php artisan make:migration add_isbn_to_buku_table`, lalu `$table->string('isbn')->nullable();`.
2. Tambah `'isbn'` ke `$fillable` di `app/Models/Buku.php`.
3. Tambah aturan di `Admin/BukuController::validasi`.
4. Tambah input di `admin/buku/form.blade.php`.
5. Tampilkan di `katalog/show.blade.php`.
6. `php artisan migrate`.

Kolom pada user mengikuti pola yang sama: migrasi, `User::$fillable`, `ProfilController::update`, `profil/edit.blade.php`, dan bila perlu form daftar.

### Resep: tambah kategori buku

1. Tambah di `Buku::KATEGORI` (`app/Models/Buku.php:17`). Tab katalog, dropdown pinjam, dan form admin ikut otomatis.
2. Buat migrasi baru untuk mengubah `enum` kolom `kategori`. Tanpa ini, database menolak nilai baru.

### Resep: tambah halaman atau fitur baru

Route di `routes/web.php` (dalam grup peran yang tepat), method di controller, view Blade `@extends('layouts.app')`, tautan menu di layout.

### Jebakan yang perlu diingat

- Pencarian di `Admin/BukuController:21` memakai `orWhere` tanpa pengelompokan. Bila menambah filter lain di halaman itu, bungkus dulu dengan `where(fn ($q) => ...)` seperti di `KatalogController`.
- Beberapa test mengandaikan batas 14 hari dan maksimal 3 buku. Test bisa gagal bila angka itu diubah.
- Jangan ubah migrasi lama pada database yang sudah berisi data; buat migrasi baru. `migrate:fresh` menghapus semua data.

## 9. Menjalankan project

```bash
composer install
php artisan migrate --seed      # sekali pada database kosong
php artisan storage:link        # agar gambar upload tampil
php artisan serve
php artisan test
```

`.env.example` memakai SQLite; menurut `Docs/Audit.md`, `.env` lokal memakai MySQL `spbuku`. Test upload membutuhkan ekstensi PHP GD.

Akun contoh (password `password`): `admin@spbuku.test` (petugas), `sari@spbuku.test`, `bima@spbuku.test`, `dewi@spbuku.test`.
