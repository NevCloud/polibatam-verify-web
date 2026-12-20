<?php

namespace Tests\Unit\Ppl;

use App\Services\KunciLogin;
use App\Services\Pengaturan;
use Tests\TestCase;

/**
 * Praktikum PPL – Unit Test 2: KunciLogin (BR-03, FR-04).
 * Akun dikunci setelah M kali gagal login berturut-turut, berlaku juga untuk login aplikasi mobile.
 * Pengaturan diganti mock (batas 3 kali, kunci 15 menit) sehingga tes tidak membaca basis data.
 */
class KunciLoginTest extends TestCase
{
    protected KunciLogin $kunciLogin;

    private string $email = 'silau@polibatam-verify.test';

    protected function setUp(): void
    {
        parent::setUp();

        $pengaturan = $this->createMock(Pengaturan::class);
        $pengaturan->method('int')->willReturnMap([
            ['login_batas_gagal', 3],
            ['login_kunci_menit', 15],
        ]);
        $this->kunciLogin = new KunciLogin($pengaturan);
        $this->kunciLogin->bersihkan($this->email);
    }

    public function test_belum_terkunci_sebelum_mencapai_batas_gagal(): void
    {
        $this->kunciLogin->gagal($this->email);
        $this->kunciLogin->gagal($this->email);

        $this->assertFalse($this->kunciLogin->terkunci($this->email));
    }

    public function test_terkunci_setelah_tiga_kali_gagal_selama_15_menit(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->kunciLogin->gagal($this->email);
        }

        $this->assertTrue($this->kunciLogin->terkunci($this->email));
        $this->assertEquals(15, $this->kunciLogin->sisaMenit($this->email));
    }

    public function test_email_beda_huruf_besar_dan_spasi_dianggap_akun_yang_sama(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->kunciLogin->gagal('  SILAU@Polibatam-Verify.test ');
        }

        $this->assertTrue($this->kunciLogin->terkunci($this->email));
    }

    public function test_kunci_berlaku_per_email_bukan_untuk_akun_lain(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->kunciLogin->gagal($this->email);
        }

        $this->assertFalse($this->kunciLogin->terkunci('keuangan@polibatam-verify.test'));
    }

    public function test_login_berhasil_membersihkan_hitungan_gagal(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->kunciLogin->gagal($this->email);
        }

        $this->kunciLogin->bersihkan($this->email);

        $this->assertFalse($this->kunciLogin->terkunci($this->email));
    }
}
