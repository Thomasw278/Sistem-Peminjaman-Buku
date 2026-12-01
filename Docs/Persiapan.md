# Persiapan

Dokumen ini mencatat pekerjaan yang **sudah selesai** pada tahap persiapan proyek Perpustakaan Mini.

## Status Selesai
- `composer install` selesai dijalankan user.
- Folder `vendor/` terisi; `vendor/autoload.php` tersedia.
- Folder `Docs/` dibuat untuk dokumentasi.
- Dokumentasi teknis ini ditulis.
- Kode aplikasi belum dibuat atau diubah — masih skeleton Laravel 12.

## Alur Kerja
1. Jalankan `composer install` di root project.
2. Verifikasi hasil: cek `vendor/autoload.php`.
3. Buat folder `Docs/` sebagai lokasi dokumentasi.
4. Tulis dokumentasi pekerjaan yang sudah selesai.

## Perubahan (Sebelum → Sesudah)
| Item | Sebelum | Sesudah |
|---|---|---|
| `vendor/` | belum ada | terisi hasil `composer install` |
| `vendor/autoload.php` | tidak ada | tersedia |
| `Docs/` | tidak ada | dibuat, berisi dokumentasi |
| `.env` | tidak ada | tetap tidak ada |
| `database/database.sqlite` | tidak ada | tetap tidak ada |
| Kode aplikasi | skeleton Laravel 12 | tidak berubah |
| `bun.lock`, `package-lock.json` | untracked | tidak disentuh |

## Fungsi/File Terkait
- `vendor/autoload.php` — autoload Composer; wajib ada agar `artisan` bisa jalan.
- `Docs/Persiapan.md` — dokumen ini.
- `composer.json`, `composer.lock` — daftar dependency yang dipasang.

## Hal Penting
- `php artisan` belum bisa dipakai normal karena `.env` belum ada dan `APP_KEY` belum dibuat.
- Database belum disiapkan (file SQLite belum dibuat, MySQL belum dikonfigurasi).
- Folder `vendor/` biasanya di-ignore git; jangan commit isinya.
- Dokumentasi hanya diperbarui saat diminta dan hanya memuat pekerjaan yang sudah jadi.
