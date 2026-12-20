<?php

namespace Tests\Unit\Ppl;

use App\Actions\Pendaftaran\SelesaikanVerifikasi;
use App\Exceptions\SudahDiverifikasi;
use App\Models\AuditLog;
use App\Models\Pendaftaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Unit Test 4: SelesaikanVerifikasi (FR-21, BR-17, K-42).
 * Percabangan setelah Admin SILAU memutuskan semua dokumen (endpoint mobile POST /verifikasi-berkas/{id}/selesai):
 * ada yang Ditolak → Perlu Revisi; semua Valid → Masuk Kuota; masih ada yang menunggu → ditolak (422).
 */
class SelesaikanVerifikasiTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    protected SelesaikanVerifikasi $selesaikan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
        $this->selesaikan = app(SelesaikanVerifikasi::class);
    }

    /** Pendaftaran Diajukan dengan status dokumen sesuai urutan $status (ktp, ijazah, skhu). */
    private function diajukanDenganDokumen(string ...$status): Pendaftaran
    {
        $p = pendaftaranBertagihan($this->pp, false);
        foreach (DB::table('dokumens')->where('pendaftaran_id', $p->id)->orderBy('id')->pluck('id') as $i => $id) {
            DB::table('dokumens')->where('id', $id)->update(['status' => $status[$i]]);
        }

        return $p;
    }

    public function test_semua_dokumen_valid_menjadi_masuk_kuota(): void
    {
        $p = $this->diajukanDenganDokumen('valid', 'valid', 'valid');

        $hasil = ($this->selesaikan)($p, $this->admin('admin_silau'));

        $this->assertEquals('masuk_kuota', $hasil->status->getValue());
        $this->assertNotNull($hasil->waktu_masuk_kuota); // awal hitungan batas pelunasan 7 hari (BR-21)
    }

    public function test_ada_dokumen_ditolak_menjadi_perlu_revisi(): void
    {
        $p = $this->diajukanDenganDokumen('valid', 'ditolak', 'valid');

        $hasil = ($this->selesaikan)($p, $this->admin('admin_silau'));

        $this->assertEquals('perlu_revisi', $hasil->status->getValue());
        $this->assertNull($hasil->fresh()->waktu_masuk_kuota);
    }

    public function test_audit_mencatat_jumlah_dokumen_yang_ditolak(): void
    {
        $p = $this->diajukanDenganDokumen('ditolak', 'ditolak', 'valid');

        ($this->selesaikan)($p, $this->admin('admin_silau'));

        $log = AuditLog::where('aksi', 'selesaikan_verifikasi')->latest('id')->firstOrFail();
        $this->assertCount(2, $log->nilai_sesudah['ditolak']);
    }

    public function test_masih_ada_dokumen_menunggu_tidak_bisa_diselesaikan(): void
    {
        $p = $this->diajukanDenganDokumen('valid', 'menunggu_verifikasi', 'valid');

        $this->expectException(ValidationException::class);
        ($this->selesaikan)($p, $this->admin('admin_silau'));
    }

    public function test_pendaftaran_yang_sudah_diselesaikan_admin_lain_ditolak(): void
    {
        $p = $this->diajukanDenganDokumen('valid', 'valid', 'valid');
        ($this->selesaikan)($p, $this->admin('admin_silau'));

        $this->expectException(SudahDiverifikasi::class); // klik kedua dari perangkat lain → 409
        ($this->selesaikan)($p, $this->admin('admin_silau'));
    }
}
