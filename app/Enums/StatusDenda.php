<?php

namespace App\Enums;

enum StatusDenda: string
{
    case TidakAda = 'tidak_ada';
    case BelumLunas = 'belum_lunas';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::TidakAda => 'Tidak ada',
            self::BelumLunas => 'Belum lunas',
            self::Lunas => 'Lunas',
        };
    }
}
