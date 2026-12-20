<?php

namespace Tests\Unit\Ppl;

use App\Exceptions\SudahDiverifikasi;
use App\Exceptions\TransisiTidakSah;
use App\Models\Dokumen;
use App\Models\Pendaftaran;
use App\Services\CekVersiData;
use App\States\Pendaftaran\NpdTerbit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Unit Test 3: CekVersiData (optimistic locking, BR-61).
 * Dua admin (web & mobile) membuka dokumen yang sama; keputusan kedua harus ditolak (HTTP 409),
 * tidak menimpa keputusan pertama.
 */
class CekVersiDataTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    protected CekVersiData $cekVersi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
        $this->cekVersi = new CekVersiData;
    }

    private function dokumen(): Dokumen
    {
        $draf = drafLengkap(buatPengguna('peserta'), $this->pp);

        return Dokumen::where('pendaftaran_id', $draf->id)->firstOrFail();
    }

    public function test_model_belum_tersimpan_tidak_punya_versi(): void
    {
        $this->assertNull(CekVersiData::versi(new Pendaftaran));
    }

    public function test_versi_adalah_updated_at_dengan_mikrodetik(): void
    {
        $versi = CekVersiData::versi($this->dokumen());

        $this->assertNotNull($versi);
        $this->assertTrue((bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{6}$/', $versi));
    }

    public function test_versi_yang_sama_boleh_mengubah_data_dan_menghasilkan_versi_baru(): void
    {
        $dokumen = $this->dokumen();
        $versiLama = CekVersiData::versi($dokumen);

        $versiBaru = $this->cekVersi->perbarui($dokumen, $versiLama, ['status' => 'valid']);

        $this->assertFalse($versiBaru === $versiLama);
        $this->assertEquals('valid', $dokumen->fresh()->status->getValue());
    }

    public function test_versi_usang_ditolak_dengan_sudah_diverifikasi(): void
    {
        $dokumen = $this->dokumen();
        $versiLama = CekVersiData::versi($dokumen);
        $this->cekVersi->perbarui($dokumen, $versiLama, ['status' => 'valid']); // admin pertama

        $this->expectException(SudahDiverifikasi::class); // admin kedua masih memegang versi lama
        $this->cekVersi->perbarui($dokumen, $versiLama, ['status' => 'ditolak']);
    }

    public function test_transisi_status_yang_tidak_sah_ditolak(): void
    {
        $draf = drafLengkap(buatPengguna('peserta'), $this->pp);

        $this->expectException(TransisiTidakSah::class); // Draf tidak boleh langsung menjadi NPD Terbit
        $this->cekVersi->transisi($draf, NpdTerbit::class, CekVersiData::versi($draf));
    }
}
