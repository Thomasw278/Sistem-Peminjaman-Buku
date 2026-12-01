<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['fiksi', 'nonfiksi']);
            $table->string('judul');
            $table->string('penulis');
            $table->string('penerbit')->nullable();
            $table->string('cover')->nullable(); // path di disk public: cover_buku/...
            $table->year('tahun_terbit')->nullable();
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('harga_buku');
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->index('judul');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku');
    }
};
