<?php

return [
    // Lama pinjam standar (hari) sebelum jatuh tempo.
    'lama_pinjam' => (int) env('PINJAM_LAMA_HARI', 7),

    // Denda per hari keterlambatan selama masih dalam batas toleransi.
    'denda_per_hari' => (int) env('PINJAM_DENDA_PER_HARI', 1000),

    // Lewat dari batas ini (hari setelah jatuh tempo) buku dianggap tidak
    // dikembalikan dan peminjam membayar sebesar harga buku.
    'batas_hilang' => (int) env('PINJAM_BATAS_HILANG_HARI', 14),

    // Jumlah buku yang boleh dipinjam bersamaan oleh satu peminjam.
    'maks_pinjaman_aktif' => (int) env('PINJAM_MAKS_AKTIF', 3),
];
