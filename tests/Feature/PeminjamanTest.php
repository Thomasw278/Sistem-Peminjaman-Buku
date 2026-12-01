<?php

namespace Tests\Feature;

use App\Enums\StatusDenda;
use App\Enums\StatusPeminjaman;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private function pinjamanLama(User $user, Buku $buku, int $hariLalu): Peminjaman
    {
        return $user->peminjaman()->create([
            'buku_id' => $buku->id,
            'tanggal_pinjam' => today()->subDays($hariLalu),
            'tanggal_jatuh_tempo' => today()->subDays($hariLalu)->addDays(config('peminjaman.lama_pinjam')),
            'status' => StatusPeminjaman::Dipinjam,
        ]);
    }

    public function test_pengunjung_bisa_melihat_katalog_tanpa_login(): void
    {
        $buku = Buku::factory()->create(['judul' => 'Laskar Pelangi']);

        $this->get('/')->assertOk()->assertSee('Laskar Pelangi');
        $this->get(route('katalog.show', $buku))->assertOk()->assertSee('Masuk untuk meminjam');
    }

    public function test_halaman_pinjaman_dan_admin_butuh_login_dan_peran(): void
    {
        $this->get(route('pinjaman.index'))->assertRedirect(route('login'));

        $peminjam = User::factory()->create();
        $this->actingAs($peminjam)->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('pinjaman.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_pendaftar_selalu_menjadi_peminjam(): void
    {
        $this->post(route('daftar'), [
            'name' => 'Coba', 'email' => 'coba@x.test', 'role' => 'admin',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pinjaman.index'));

        $this->assertSame('peminjam', User::firstWhere('email', 'coba@x.test')->role);
    }

    public function test_combobox_hanya_berisi_buku_yang_stoknya_ada(): void
    {
        Buku::factory()->create(['judul' => 'Ada Stok', 'stok' => 2]);
        Buku::factory()->create(['judul' => 'Stok Habis', 'stok' => 0]);

        $this->actingAs(User::factory()->create())
            ->get(route('pinjaman.create'))
            ->assertOk()->assertSee('Ada Stok')->assertDontSee('Stok Habis');
    }

    public function test_meminjam_mengurangi_stok_satu(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 2]);

        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $buku->id])
            ->assertRedirect(route('pinjaman.index'));

        $this->assertSame(1, $buku->fresh()->stok);
        $p = $user->peminjaman()->first();
        $this->assertSame(StatusPeminjaman::Dipinjam, $p->status);
        $this->assertTrue($p->tanggal_jatuh_tempo->isSameDay(today()->addDays(config('peminjaman.lama_pinjam'))));
    }

    public function test_tidak_bisa_meminjam_buku_yang_stoknya_habis(): void
    {
        $buku = Buku::factory()->create(['stok' => 0]);

        $this->actingAs(User::factory()->create())
            ->post(route('pinjaman.store'), ['buku_id' => $buku->id])
            ->assertSessionHasErrors('peminjaman');

        $this->assertSame(0, $buku->fresh()->stok);
        $this->assertSame(0, Peminjaman::count());
    }

    public function test_kembali_tepat_waktu_menambah_stok_tanpa_denda(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 0]);
        $p = $this->pinjamanLama($user, $buku, 3);

        $this->actingAs($user)->patch(route('pinjaman.kembalikan', $p))->assertRedirect();

        $p->refresh();
        $this->assertSame(StatusPeminjaman::Dikembalikan, $p->status);
        $this->assertEquals(0, $p->denda);
        $this->assertSame(StatusDenda::TidakAda, $p->status_denda);
        $this->assertSame(1, $buku->fresh()->stok);
    }

    public function test_kembali_terlambat_kena_denda_harian(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 0, 'harga_buku' => 90000]);
        $p = $this->pinjamanLama($user, $buku, config('peminjaman.lama_pinjam') + 5); // telat 5 hari

        $this->actingAs($user)->patch(route('pinjaman.kembalikan', $p));

        $p->refresh();
        $this->assertSame(StatusPeminjaman::DikembalikanTerlambat, $p->status);
        $this->assertEquals(5 * config('peminjaman.denda_per_hari'), $p->denda);
        $this->assertSame(StatusDenda::BelumLunas, $p->status_denda);
        $this->assertSame(1, $buku->fresh()->stok);
    }

    public function test_telat_tepat_14_hari_masih_denda_harian(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 0, 'harga_buku' => 90000]);
        $p = $this->pinjamanLama($user, $buku, config('peminjaman.lama_pinjam') + 14);

        $this->actingAs($user)->patch(route('pinjaman.kembalikan', $p));

        $p->refresh();
        $this->assertSame(StatusPeminjaman::DikembalikanTerlambat, $p->status);
        $this->assertEquals(14 * config('peminjaman.denda_per_hari'), $p->denda);
    }

    public function test_lewat_14_hari_dianggap_tidak_dikembalikan_dan_denda_harga_buku(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 0, 'harga_buku' => 90000]);
        $p = $this->pinjamanLama($user, $buku, config('peminjaman.lama_pinjam') + 15);

        $this->actingAs($user)->get(route('pinjaman.index'))->assertOk()->assertSee('Tidak Dikembalikan');

        $p->refresh();
        $this->assertSame(StatusPeminjaman::TidakDikembalikan, $p->status);
        $this->assertEquals(90000, $p->denda);
        $this->assertSame(StatusDenda::BelumLunas, $p->status_denda);
        $this->assertSame(0, $buku->fresh()->stok, 'Buku hilang tidak menambah stok');

        $this->actingAs($user)->patch(route('pinjaman.kembalikan', $p))->assertSessionHasErrors('peminjaman');
    }

    public function test_peminjam_tidak_bisa_mengembalikan_pinjaman_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 0]);
        $p = $this->pinjamanLama($pemilik, $buku, 1);

        $this->actingAs(User::factory()->create())
            ->patch(route('pinjaman.kembalikan', $p))->assertForbidden();

        $this->assertSame(StatusPeminjaman::Dipinjam, $p->fresh()->status);
    }

    public function test_denda_belum_lunas_memblokir_pinjaman_baru_sampai_admin_melunasi(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 0]);
        $p = $this->pinjamanLama($user, $buku, config('peminjaman.lama_pinjam') + 2);
        $this->actingAs($user)->patch(route('pinjaman.kembalikan', $p));

        $lain = Buku::factory()->create(['stok' => 1]);
        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $lain->id])
            ->assertSessionHasErrors('peminjaman');

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.peminjaman.lunasi', $p))->assertRedirect();
        $this->assertSame(StatusDenda::Lunas, $p->fresh()->status_denda);

        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $lain->id])
            ->assertSessionHasNoErrors();
    }

    public function test_batas_pinjaman_aktif_dan_judul_ganda(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->count(4)->create(['stok' => 5]);

        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $buku[0]->id]);
        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $buku[0]->id])
            ->assertSessionHasErrors('peminjaman');

        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $buku[1]->id]);
        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $buku[2]->id]);
        $this->actingAs($user)->post(route('pinjaman.store'), ['buku_id' => $buku[3]->id])
            ->assertSessionHasErrors('peminjaman');

        $this->assertSame(3, $user->peminjaman()->count());
    }

    public function test_upload_cover_dan_foto_profil_ke_folder_masing_masing(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.buku.store'), [
            'judul' => 'Buku Baru', 'penulis' => 'Penulis', 'kategori' => 'nonfiksi',
            'stok' => 2, 'harga_buku' => 50000,
            'cover' => UploadedFile::fake()->image('cover.jpg', 400, 600),
        ])->assertRedirect(route('admin.buku.index'));

        $cover = Buku::firstWhere('judul', 'Buku Baru')->cover;
        $this->assertStringStartsWith('cover_buku/', $cover);
        Storage::disk('public')->assertExists($cover);

        $this->actingAs($admin)->put(route('profil.update'), [
            'name' => $admin->name, 'email' => $admin->email,
            'foto_profil' => UploadedFile::fake()->image('saya.png', 200, 200),
        ])->assertRedirect();

        $foto = $admin->fresh()->foto_profil;
        $this->assertStringStartsWith('foto_profil/', $foto);
        Storage::disk('public')->assertExists($foto);
    }

    public function test_buku_dengan_riwayat_tidak_bisa_dihapus(): void
    {
        $buku = Buku::factory()->create(['stok' => 0]);
        $this->pinjamanLama(User::factory()->create(), $buku, 1);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.buku.destroy', $buku))->assertSessionHasErrors('buku');

        $this->assertModelExists($buku);
    }
}
