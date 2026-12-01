<?php

namespace App\Models;

use Database\Factories\BukuFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Buku extends Model
{
    /** @use HasFactory<BukuFactory> */
    use HasFactory;

    public const KATEGORI = ['fiksi' => 'Fiksi', 'nonfiksi' => 'Nonfiksi'];

    protected $table = 'buku';

    protected $fillable = [
        'kategori',
        'judul',
        'penulis',
        'penerbit',
        'cover',
        'tahun_terbit',
        'stok',
        'harga_buku',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'harga_buku' => 'integer',
            'tahun_terbit' => 'integer',
        ];
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    /** Buku yang masih bisa dipinjam (stok > 0). */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('stok', '>', 0);
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? Storage::disk('public')->url($this->cover) : null;
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    /** Warna sampul cadangan, stabil per judul, untuk buku tanpa cover. */
    public function warnaSampul(): string
    {
        $palet = ['#2f4a3a', '#6b2d2a', '#2b3d5c', '#7a5a1f', '#4a3557', '#3d4f4f', '#8a4b2a', '#26323a'];

        return $palet[crc32($this->judul) % count($palet)];
    }
}
