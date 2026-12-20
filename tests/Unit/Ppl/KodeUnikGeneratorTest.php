<?php

namespace Tests\Unit\Ppl;

use App\Models\Tagihan;
use App\Services\KodeUnikGenerator;
use App\Services\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Unit Test 5: KodeUnikGenerator (BR-29).
 * Kode unik 3 digit ditambahkan ke nominal tagihan agar Admin Keuangan bisa mencocokkan transfer di aplikasi mobile.
 * Kode tidak boleh kembar dengan tagihan terbuka bernominal dasar sama.
 */
class KodeUnikGeneratorTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
    }

    /** Generator dengan rentang kode unik dari mock pengaturan. */
    private function generator(int $min, int $maks): KodeUnikGenerator
    {
        $pengaturan = $this->createMock(Pengaturan::class);
        $pengaturan->expects($this->once())->method('get')->with('kode_unik_rentang')->willReturn(['min' => $min, 'maks' => $maks]);

        return new KodeUnikGenerator($pengaturan);
    }

    private function tagihanTerbuka(): Tagihan
    {
        $p = pendaftaranBertagihan($this->pp);

        return Tagihan::where('pendaftaran_id', $p->id)->firstOrFail();
    }

    public function test_kode_unik_berada_di_dalam_rentang_pengaturan(): void
    {
        $kode = $this->generator(1, 999)->untuk(300000);

        $this->assertTrue($kode >= 1 && $kode <= 999);
    }

    public function test_nominal_total_sama_dengan_nominal_dasar_ditambah_kode_unik(): void
    {
        $t = $this->tagihanTerbuka();

        $this->assertEquals($t->nominal_dasar + $t->kode_unik, $t->nominal_total);
    }

    public function test_kode_yang_dipakai_tagihan_terbuka_dilewati(): void
    {
        $t = $this->tagihanTerbuka();

        $kode = $this->generator($t->kode_unik, $t->kode_unik + 1)->untuk($t->nominal_dasar);

        $this->assertEquals($t->kode_unik + 1, $kode);
    }

    public function test_kode_boleh_sama_untuk_nominal_dasar_berbeda(): void
    {
        $t = $this->tagihanTerbuka();

        $kode = $this->generator($t->kode_unik, $t->kode_unik)->untuk($t->nominal_dasar + 1);

        $this->assertEquals($t->kode_unik, $kode);
    }

    public function test_semua_kode_terpakai_menghasilkan_galat(): void
    {
        $t = $this->tagihanTerbuka();

        $this->expectException(RuntimeException::class);
        $this->generator($t->kode_unik, $t->kode_unik)->untuk($t->nominal_dasar);
    }
}
