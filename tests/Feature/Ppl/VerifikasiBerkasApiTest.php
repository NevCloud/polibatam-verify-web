<?php

namespace Tests\Feature\Ppl;

use App\Models\Dokumen;
use App\Models\Pendaftaran;
use App\Services\CekVersiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Feature Test: controller utama API mobile, VerifikasiBerkasController (Admin SILAU).
 * GET antrean, GET detail, PUT keputusan dokumen, POST selesai; 401, 403, 404, 409, 422.
 * Catatan: API v1 tidak punya endpoint POST create (201) maupun DELETE (BR-66); lihat laporan Bagian 5.
 */
class VerifikasiBerkasApiTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
        $this->token = $this->tokenAdmin('admin_silau');
    }

    private function putuskan(Pendaftaran $p, Dokumen $d, string $keputusan = 'valid', ?string $versi = null): TestResponse
    {
        return $this->putJson("/api/v1/verifikasi-berkas/{$p->id}/dokumen/{$d->id}", [
            'keputusan' => $keputusan,
            'versi' => $versi ?? CekVersiData::versi($d->fresh()),
            'kriteria' => $this->kriteria($d->jenis),
        ], $this->bearer($this->token));
    }

    public function test_401_tanpa_token(): void
    {
        $response = $this->getJson('/api/v1/verifikasi-berkas');

        $response->assertStatus(401)
            ->assertJson(['success' => false, 'code' => 'UNAUTHENTICATED']);
    }

    public function test_200_get_all_antrean_tanpa_draf(): void
    {
        pendaftaranBertagihan($this->pp, false);
        pendaftaranBertagihan($this->pp, false);
        drafLengkap(buatPengguna('peserta'), $this->pp); // Draf tidak boleh muncul (BR-64)

        $response = $this->getJson('/api/v1/verifikasi-berkas', $this->bearer($this->token));

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_get_all_mengikuti_per_page(): void
    {
        pendaftaranBertagihan($this->pp, false);
        pendaftaranBertagihan($this->pp, false);

        $this->getJson('/api/v1/verifikasi-berkas?per_page=1', $this->bearer($this->token))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJson(['meta' => ['page' => 1, 'per_page' => 1, 'total' => 2]]);
    }

    public function test_get_detail_by_id(): void
    {
        $p = pendaftaranBertagihan($this->pp, false);

        $response = $this->getJson("/api/v1/verifikasi-berkas/{$p->id}", $this->bearer($this->token));

        $response->assertOk()
            ->assertJson(['data' => [
                'id' => $p->id,
                'nomor_pendaftaran' => $p->nomor_pendaftaran,
                'status' => 'diajukan',
                'bisa_diputuskan' => true,
            ]])
            ->assertJsonCount(3, 'data.dokumen');
    }

    public function test_404_detail_draf_dan_id_tidak_ada(): void
    {
        $draf = drafLengkap(buatPengguna('peserta'), $this->pp);

        $this->getJson("/api/v1/verifikasi-berkas/{$draf->id}", $this->bearer($this->token))->assertNotFound();
        $this->getJson('/api/v1/verifikasi-berkas/999999', $this->bearer($this->token))
            ->assertNotFound()
            ->assertJson(['code' => 'NOT_FOUND']);
    }

    public function test_put_update_keputusan_dokumen(): void
    {
        $p = pendaftaranBertagihan($this->pp, false);
        $dokumen = Dokumen::where('pendaftaran_id', $p->id)->firstOrFail();

        $response = $this->putuskan($p, $dokumen);

        $response->assertOk()->assertJsonPath('data.status', 'valid');
        $this->assertDatabaseHas('dokumens', ['id' => $dokumen->id, 'status' => 'valid']);
        $this->assertDatabaseHas('verifikasi_dokumens', [
            'dokumen_versi_id' => $dokumen->versi_aktif_id,
            'keputusan' => 'valid',
            'kanal' => 'mobile',
        ]);
    }

    public function test_422_validation_error_tanpa_keputusan_dan_versi(): void
    {
        $p = pendaftaranBertagihan($this->pp, false);
        $dokumen = Dokumen::where('pendaftaran_id', $p->id)->firstOrFail();

        $response = $this->putJson("/api/v1/verifikasi-berkas/{$p->id}/dokumen/{$dokumen->id}", [], $this->bearer($this->token));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['keputusan', 'versi']);
        $this->assertDatabaseCount('verifikasi_dokumens', 0);
    }

    public function test_409_keputusan_dengan_versi_usang(): void
    {
        $p = pendaftaranBertagihan($this->pp, false);
        $dokumen = Dokumen::where('pendaftaran_id', $p->id)->firstOrFail();

        $this->putuskan($p, $dokumen, versi: '2000-01-01 00:00:00.000000')
            ->assertStatus(409)
            ->assertJson(['code' => 'SUDAH_DIVERIFIKASI']);
    }

    public function test_post_selesai_semua_valid_menjadi_masuk_kuota(): void
    {
        $p = pendaftaranBertagihan($this->pp, false);
        foreach (Dokumen::where('pendaftaran_id', $p->id)->get() as $d) {
            $this->putuskan($p, $d)->assertOk();
        }

        $response = $this->postJson("/api/v1/verifikasi-berkas/{$p->id}/selesai", [], $this->bearer($this->token));

        $response->assertOk()->assertJsonPath('data.status', 'masuk_kuota');
        $this->assertDatabaseHas('pendaftarans', ['id' => $p->id, 'status' => 'masuk_kuota']);
    }

    public function test_403_admin_keuangan_tidak_boleh_membuka_antrean_berkas(): void
    {
        $this->getJson('/api/v1/verifikasi-berkas', $this->bearer($this->tokenAdmin('admin_keuangan')))
            ->assertForbidden();
    }
}
