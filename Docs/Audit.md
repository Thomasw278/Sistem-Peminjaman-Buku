# Audit

## Tujuan

Merekam hasil audit kode project SPBuku (Laravel 12 + Blade): kebenaran logika, keamanan, kualitas repo, dan kesiapan jalan. Audit awal: tidak ada kode yang diubah. Dokumen ini diperbarui 1 Des 2026 setelah env, migrasi, dan test dijalankan.

## Ruang lingkup dan metode

- Membaca seluruh controller, model, service, policy, middleware, enum, migration, seeder, test, dan view.
- Menjalankan `php artisan route:list`, `vendor/bin/pint --test`, `php artisan test`, `php artisan migrate:status`, `php artisan db:show`.
- Memeriksa file yang di-commit (`git ls-files`), `.gitignore`, `phpunit.xml`, dan isi database.

## Hasil pemeriksaan (1 Des 2026)

| Pemeriksaan | Hasil |
|---|---|
| Route | 23 route terdaftar, sesuai kebutuhan |
| `php artisan test` | 16 lolos, 1 gagal (hanya karena GD mati) |
| `vendor/bin/pint --test` | Gagal, 3 file |
| Koneksi DB | MySQL `spbuku` @127.0.0.1 tersambung |
| Migrasi | 5 migrasi `Ran`; tabel users, cache, jobs, buku, peminjaman ada |
| Isi DB | Belum di-seed: 0 user, 0 buku |

## Temuan prioritas P0

1. **`spbuku` di root adalah database SQLite dan masih ter-commit.** Berisi 4 user (email, no_hp, hash password) dan 7 peminjaman. `.gitignore` hanya mengabaikan `database/*.sqlite*`, bukan root.
2. **`.env` ikut ter-commit** (commit `1a926e1 Config env`). APP_KEY dan password DB masuk history. `.gitignore` tidak punya baris `.env`, hanya `.env.backup` dan `.env.production`. Bila repo pernah di-push, anggap bocor: ganti APP_KEY dan password DB.
3. **`public/storage` tidak ada.** File cover dan foto profil tidak tampil (404). Perlu `php artisan storage:link`.
4. **Ekstensi GD tidak aktif.** Test upload gagal di `UploadedFile::fake()->image()` (`LogicException: GD extension is not installed`). Ini satu-satunya test yang gagal.
5. **Data seed belum dimuat.** `DatabaseSeeder` siap (12 buku, 7 peminjaman, akun demo) tetapi belum dijalankan.

**Selesai sejak audit awal:** `.env` kini ada dengan APP_KEY dan koneksi MySQL yang valid; 16 test yang dulu gagal kini lolos; migrasi sudah dijalankan di database yang benar.

## Temuan prioritas P1

6. **`POST /daftar` tanpa throttle** (`routes/web.php:19`). Login sudah `throttle:6,1`; daftar belum.
7. **Pipeline frontend mubazir.** `vite.config.js`, `package.json` (vite + tailwind), `resources/css/app.css`, dan `resources/js/*` tidak dipakai. `layouts/app.blade.php:7` memuat `public/css/app.css` biasa, sehingga `npm run build` tidak berpengaruh. `filemtime()` juga fatal bila file hilang.
8. **Artefak generator masuk git.** 40 file `graphify-out/` masih tracked. `.gitignore:25` sudah dibetulkan menjadi `/graphify-out`, tetapi file lama belum dikeluarkan dari index.
9. **Dua lockfile.** `bun.lock` dan `package-lock.json` ada; `composer.json` memakai npm.
10. **README masih bawaan Laravel.** Tidak ada cara setup, akun demo, atau aturan denda.
11. **Buku "tidak dikembalikan" tidak bisa diselamatkan.** `PeminjamanService::kembalikan()` menolak status ini (`app/Services/PeminjamanService.php:70`) dan stok tidak kembali; admin tidak punya aksi bila buku ditemukan.
12. **Race kecil batas pinjaman.** Lock hanya pada baris buku (`app/Services/PeminjamanService.php:24`), bukan baris user.

## Temuan prioritas P2

13. `app/Policies/PeminjamanPolicy.php:19` memakai `===` antara `user_id` dan `id`.
14. `app/Http/Controllers/Admin/BukuController.php:21` pencarian `OR` tidak dikelompokkan.
15. `app/Http/Controllers/KatalogController.php:20` — parameter `kategori[]` bisa memicu warning array-to-string.
16. `resources/views/welcome.blade.php` sisa scaffold, tidak dipakai.
17. Pint gagal di `app/Models/User.php`, `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`.
18. Kategori dobel: enum migration dan konstanta `Buku::KATEGORI`.
19. `no_hp` tanpa validasi format; ganti email tidak mereset `email_verified_at` (verifikasi tidak dipakai).
20. Seeder tidak mengurangi stok untuk pinjaman aktif (disengaja, ada komentar).
21. Test belum mencakup filter katalog, update buku/cover, validasi profil, filter status admin, dan seeder.

## Bagian yang sudah baik

- Tidak ada `{!! !!}`; output di-escape. `Js::from` dipakai di confirm.
- CSRF aktif, `session()->regenerate()` saat login, password di-cast `hashed`, `role` tidak `fillable`.
- Otorisasi berlapis: middleware `role` + policy. Admin tidak bisa meminjam; peminjam tidak bisa mengembalikan milik orang lain.
- Transaksi + `lockForUpdate` + cek stok di `PeminjamanService`.
- Aturan denda terpusat di `config/peminjaman.php` dan konsisten dengan scheduler `routes/console.php`.
- Tidak ada SQL injection; eager loading mencegah N+1; timezone `Asia/Jakarta` benar.
- Koneksi MySQL dari `.env` terbukti jalan; migrasi bersih di database baru.

## Catatan

Audit hanya membaca dan menjalankan perintah cek. Tidak ada file kode project yang diubah.
