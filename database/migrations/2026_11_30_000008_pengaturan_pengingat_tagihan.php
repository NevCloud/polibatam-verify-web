<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P12 (AE-14, NFR-40, PRD P12): jadwal pengingat tagihan `tagihan:kirim-pengingat` = H-7 dan H-1 (PRD/CLAUDE.md),
 * disimpan sebagai parameter agar dapat diubah Super Admin tanpa ubah kode. INSERT IGNORE: aman untuk DB baru & lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::connection($this->getConnection())->statement(
            "INSERT IGNORE INTO pengaturans (kunci, nilai, keterangan, diubah_oleh, created_at, updated_at)
             VALUES ('pengingat_tagihan_hari', CAST('[7, 1]' AS JSON), 'Pengingat tagihan H-N sebelum jatuh tempo (FR-53, P12)', NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP())");
    }

    public function down(): void
    {
        DB::connection($this->getConnection())->table('pengaturans')->where('kunci', 'pengingat_tagihan_hari')->delete();
    }
};
