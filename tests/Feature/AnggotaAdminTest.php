<?php

namespace Tests\Feature;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use App\Models\Buku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_mencari_anggota_berdasarkan_nama_dan_email(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Sari Wulandari', 'email' => 'sari@x.test']);
        User::factory()->create(['name' => 'Bima Prasetyo', 'email' => 'bima@x.test']);

        $this->actingAs($admin)
            ->get(route('admin.anggota.index', ['cari' => 'Sari']))
            ->assertOk()->assertSee('Sari Wulandari')->assertDontSee('Bima Prasetyo');

        $this->actingAs($admin)
            ->get(route('admin.anggota.index', ['cari' => 'bima@x.test']))
            ->assertOk()->assertSee('Bima Prasetyo')->assertDontSee('Sari Wulandari');
    }

    public function test_filter_tunggakan_hanya_menampilkan_yang_berdenda(): void
    {
        $admin = User::factory()->admin()->create();
        $berdenda = User::factory()->create(['name' => 'Dewi Anggraini']);
        $bersih = User::factory()->create(['name' => 'Bima Prasetyo']);
        $buku = Buku::factory()->create();

        $berdenda->peminjaman()->create([
            'buku_id' => $buku->id,
            'tanggal_pinjam' => today()->subDays(10),
            'tanggal_jatuh_tempo' => today()->subDays(3),
            'status' => StatusPeminjaman::DikembalikanTerlambat,
            'denda' => 3000,
            'status_denda' => StatusDenda::BelumLunas,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.anggota.index', ['filter' => 'tunggakan']))
            ->assertOk()->assertSee('Dewi Anggraini')->assertDontSee('Bima Prasetyo');
    }

    public function test_peminjam_tidak_bisa_membuka_halaman_anggota(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.anggota.index'))
            ->assertForbidden();
    }
}