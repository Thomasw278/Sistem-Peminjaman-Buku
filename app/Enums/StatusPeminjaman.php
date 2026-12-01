<?php

namespace App\Enums;

enum StatusPeminjaman: string
{
    case Dipinjam = 'dipinjam';
    case Dikembalikan = 'dikembalikan';
    case DikembalikanTerlambat = 'dikembalikan_terlambat';
    case TidakDikembalikan = 'tidak_dikembalikan';

    public function label(): string
    {
        return match ($this) {
            self::Dipinjam => 'Dipinjam',
            self::Dikembalikan => 'Dikembalikan',
            self::DikembalikanTerlambat => 'Dikembalikan Terlambat',
            self::TidakDikembalikan => 'Tidak Dikembalikan',
        };
    }

    /** Kelas CSS untuk cap status. */
    public function tone(): string
    {
        return match ($this) {
            self::Dipinjam => 'ink',
            self::Dikembalikan => 'green',
            self::DikembalikanTerlambat => 'amber',
            self::TidakDikembalikan => 'red',
        };
    }
}
