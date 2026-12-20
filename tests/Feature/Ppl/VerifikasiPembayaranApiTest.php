<?php

namespace Tests\Feature\Ppl;

use App\Models\Tagihan;
use App\Services\CekVersiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Feature Test: controller tambahan API mobile, VerifikasiPembayaranController (Admin Keuangan).
 */
class VerifikasiPembayaranApiTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
        $this->token = $this->tokenAdmin('admin_keuangan');
    }

    /** Tagihan formulir dengan bukti transfer; pendaftaran Masuk Kuota (lolos gerbang ganda) kecuali $masukKuota = false. */
    private function tagihanBerbukti(bool $masukKuota = true): Tagihan
    {
        $p = pendaftaranBertagihan($this->pp, $masukKuota);
        $t = Tagihan::where('pendaftaran_id', $p->id)->firstOrFail();
        $this->actingAs($p->user)
            ->post(route('tagihan.unggah', $t), ['berkas' => berkasPdf()] + dataPengiriman($t->nominal_total))
            ->assertSessionHasNoErrors();

        return $t->fresh();
    }

    public function test_200_get_all_antrean_pembayaran(): void
    {
        $this->tagihanBerbukti();
        $this->tagihanBerbukti(false);

        $this->getJson('/api/v1/verifikasi-pembayaran', $this->bearer($this->token))
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/verifikasi-pembayaran?siap=1', $this->bearer($this->token))
            ->assertOk()
            ->assertJsonCount(1, 'data'); // hanya yang lolos gerbang ganda (BR-74)
    }

    public function test_get_detail_berdasarkan_kode_referensi(): void
    {
        $t = $this->tagihanBerbukti();

        $this->getJson("/api/v1/verifikasi-pembayaran/{$t->kode_referensi}", $this->bearer($this->token))
            ->assertOk()
            ->assertJson(['data' => [
                'kode_referensi' => $t->kode_referensi,
                'nominal_total' => $t->nominal_total,
                'status' => 'menunggu_verifikasi',
            ]]);
    }

    public function test_post_lunas_mengubah_status_tagihan(): void
    {
        $t = $this->tagihanBerbukti();

        $this->postJson("/api/v1/verifikasi-pembayaran/{$t->kode_referensi}/lunas", ['versi' => CekVersiData::versi($t)], $this->bearer($this->token))
            ->assertOk()
            ->assertJsonPath('data.status', 'lunas');

        $this->assertDatabaseHas('tagihans', ['id' => $t->id, 'status' => 'lunas']);
        $this->assertDatabaseHas('peserta_didiks', ['pendaftaran_id' => $t->pendaftaran_id]); // NPD terbit
    }

    public function test_422_tolak_tanpa_catatan(): void
    {
        $t = $this->tagihanBerbukti();

        $this->postJson("/api/v1/verifikasi-pembayaran/{$t->kode_referensi}/tolak", ['versi' => CekVersiData::versi($t)], $this->bearer($this->token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['catatan']);
    }

    public function test_404_kode_referensi_tidak_ada(): void
    {
        $this->getJson('/api/v1/verifikasi-pembayaran/TIDAK-ADA-999', $this->bearer($this->token))
            ->assertNotFound();
    }

    public function test_401_tanpa_token(): void
    {
        $this->getJson('/api/v1/verifikasi-pembayaran')->assertStatus(401);
    }
}
