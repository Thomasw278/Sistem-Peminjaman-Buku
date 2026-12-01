<?php

namespace App\Models;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $fillable = [
        'user_id',
        'buku_id',
        'tanggal_pinjam',
        'tanggal_jatuh_tempo',
        'tanggal_kembali',
        'status',
        'denda',
        'status_denda',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_kembali' => 'date',
            'status' => StatusPeminjaman::class,
            'status_denda' => StatusDenda::class,
            'denda' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusPeminjaman::Dipinjam);
    }

    public function sedangDipinjam(): bool
    {
        return $this->status === StatusPeminjaman::Dipinjam;
    }

    /**
     * Jumlah hari lewat jatuh tempo, dihitung sampai tanggal kembali
     * (atau sampai hari ini kalau buku belum kembali). Tidak pernah negatif.
     */
    public function hariTelat(?Carbon $per = null): int
    {
        $acuan = ($per ?? $this->tanggal_kembali ?? today())->copy()->startOfDay();
        $selisih = (int) $this->tanggal_jatuh_tempo->copy()->startOfDay()->diffInDays($acuan, false);

        return max(0, $selisih);
    }

    /** Sisa hari sebelum jatuh tempo (negatif = sudah lewat). */
    public function sisaHari(): int
    {
        return (int) today()->diffInDays($this->tanggal_jatuh_tempo->copy()->startOfDay(), false);
    }

    /** Denda yang akan dikenakan bila buku dikembalikan hari ini. */
    public function perkiraanDenda(): int
    {
        $telat = $this->hariTelat(today());

        if ($telat === 0) {
            return 0;
        }

        if ($telat > config('peminjaman.batas_hilang')) {
            return (int) $this->buku->harga_buku;
        }

        return $telat * (int) config('peminjaman.denda_per_hari');
    }
}
