<?php

namespace Tests\Unit\Ppl;

use App\Services\NikHasher;
use RuntimeException;
use Tests\TestCase;

/**
 * Praktikum PPL – Unit Test 1: NikHasher.
 * NIK tampil tersamar di aplikasi mobile (BR-62) dan dicari lewat HMAC tanpa dekripsi (K-36).
 * Memakai Tests\TestCase hanya untuk config(); tidak menyentuh basis data.
 */
class NikHasherTest extends TestCase
{
    protected NikHasher $nikHasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->nikHasher = new NikHasher;
    }

    public function test_nik_disamarkan_untuk_tampilan_mobile(): void
    {
        // Arrange
        $nik = '2171000000000427';
        $expectedResult = '2171 •••• •••• 0427';

        // Act
        $result = NikHasher::samarkan($nik);

        // Assert
        $this->assertEquals($expectedResult, $result);
    }

    public function test_nik_kosong_atau_terlalu_pendek_disamarkan_penuh(): void
    {
        $this->assertEquals('••••', NikHasher::samarkan(null));
        $this->assertEquals('••••', NikHasher::samarkan('1234567'));
    }

    public function test_hash_konsisten_walau_nik_ditulis_dengan_spasi(): void
    {
        $hashRapat = $this->nikHasher->hash('2171020807070003');
        $hashBerspasi = $this->nikHasher->hash('2171 0208 0707 0003');

        $this->assertEquals($hashRapat, $hashBerspasi);
        $this->assertTrue(strlen($hashRapat) === 64); // HMAC-SHA256 dalam heksadesimal
    }

    public function test_nik_berbeda_menghasilkan_hash_berbeda(): void
    {
        $hashA = $this->nikHasher->hash('2171020807070003');
        $hashB = $this->nikHasher->hash('2171020807070004');

        $this->assertFalse(hash_equals($hashA, $hashB));
    }

    public function test_kunci_hmac_kurang_dari_32_byte_ditolak(): void
    {
        config(['app.nik_hmac_key' => 'kunci-pendek']);

        $this->expectException(RuntimeException::class);
        $this->nikHasher->hash('2171020807070003');
    }

    public function test_kunci_hmac_tidak_boleh_sama_dengan_app_key(): void
    {
        config(['app.nik_hmac_key' => config('app.key')]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak boleh sama dengan APP_KEY');
        $this->nikHasher->hash('2171020807070003');
    }
}
