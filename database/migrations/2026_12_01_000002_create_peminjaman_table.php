<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            // Riwayat tidak boleh hilang: user/buku yang punya peminjaman tidak bisa dihapus.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('buku_id')->constrained('buku')->restrictOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('tanggal_jatuh_tempo');
            $table->date('tanggal_kembali')->nullable();
            $table->enum('status', ['dipinjam', 'dikembalikan', 'dikembalikan_terlambat', 'tidak_dikembalikan'])
                ->default('dipinjam');
            $table->decimal('denda', 10, 2)->default(0);
            $table->enum('status_denda', ['tidak_ada', 'belum_lunas', 'lunas'])->default('tidak_ada');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
