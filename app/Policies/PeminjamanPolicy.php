<?php

namespace App\Policies;

use App\Models\Peminjaman;
use App\Models\User;

class PeminjamanPolicy
{
    /** Peminjam hanya boleh membuat peminjaman untuk dirinya sendiri. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /** Pemilik pinjaman boleh mengembalikan; admin boleh mencatat pengembalian siapa pun. */
    public function kembalikan(User $user, Peminjaman $peminjaman): bool
    {
        return $user->isAdmin() || $peminjaman->user_id === $user->id;
    }

    public function lunasi(User $user, Peminjaman $peminjaman): bool
    {
        return $user->isAdmin();
    }
}
