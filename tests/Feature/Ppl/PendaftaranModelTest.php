<?php

namespace Tests\Feature\Ppl;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Feature Test: model utama Pendaftaran (CRUD).
 * Pendaftaran adalah data yang diverifikasi Admin SILAU lewat aplikasi mobile.
 */
class PendaftaranModelTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
    }

    /** @param  array<string, mixed>  $atribut */
    private function buatPendaftaran(array $atribut = []): Pendaftaran
    {
        return Pendaftaran::create($atribut + [
            'nomor_pendaftaran' => 'PV-2026-900001',
            'user_id' => buatPengguna('peserta')->id,
            'peminatan_periode_id' => $this->pp->id,
            'nama_lengkap' => 'Jane Doe',
            'no_hp' => '081234567890',
        ]);
    }

    public function test_dapat_membuat_pendaftaran_baru(): void
    {
        // Arrange & Act
        $pendaftaran = $this->buatPendaftaran();

        // Assert
        $this->assertDatabaseHas('pendaftarans', [
            'nomor_pendaftaran' => 'PV-2026-900001',
            'nama_lengkap' => 'Jane Doe',
            'status' => 'draf', // status awal state machine
        ]);
        $this->assertNotNull($pendaftaran->id);
    }

    public function test_dapat_mengambil_pendaftaran_berdasarkan_id(): void
    {
        $pendaftaran = $this->buatPendaftaran(['nama_lengkap' => 'John Doe']);

        $ditemukan = Pendaftaran::find($pendaftaran->id);

        $this->assertNotNull($ditemukan);
        $this->assertEquals('John Doe', $ditemukan->nama_lengkap);
        $this->assertEquals($pendaftaran->id, $ditemukan->id);
    }

    public function test_dapat_update_pendaftaran(): void
    {
        $pendaftaran = $this->buatPendaftaran();

        $pendaftaran->update(['no_hp' => '089999999999']);

        $this->assertDatabaseHas('pendaftarans', [
            'id' => $pendaftaran->id,
            'no_hp' => '089999999999',
        ]);
    }

    public function test_dapat_delete_pendaftaran(): void
    {
        $pendaftaran = $this->buatPendaftaran();
        $id = $pendaftaran->id;

        $pendaftaran->delete();

        $this->assertDatabaseMissing('pendaftarans', ['id' => $id]);
    }

    public function test_jumlah_baris_bertambah_sesuai_data_yang_dibuat(): void
    {
        $this->buatPendaftaran();
        $this->buatPendaftaran(['nomor_pendaftaran' => 'PV-2026-900002']);

        $this->assertDatabaseCount('pendaftarans', 2);
    }

    public function test_draf_tidak_terlihat_oleh_admin(): void
    {
        $this->buatPendaftaran(); // Draf
        $diajukan = pendaftaranBertagihan($this->pp, false);

        $terlihat = Pendaftaran::untukAdmin()->get();

        $this->assertCount(1, $terlihat);
        $this->assertEquals($diajukan->id, $terlihat->first()->id);
    }
}
