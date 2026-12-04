<?php

use App\Support\Database\BerkasSql;
use Illuminate\Database\Migrations\Migration;

/**
 * T-35 (disetujui 30-11-2026): v_data_pendaftaran tidak lagi memuat Draf yang dibatalkan saat periode ditutup
 * (`waktu_pengajuan IS NOT NULL`). VIEW dibuat ulang dari database/paket-db/sql/02_view.sql (CREATE OR REPLACE);
 * GRANT SELECT pv_report pada VIEW tetap berlaku (hak melekat pada nama objek).
 */
return new class extends Migration
{
    public function up(): void
    {
        BerkasSql::jalankan('02_view.sql', $this->getConnection());
    }

    public function down(): void
    {
        // Versi sebelumnya hanya berbeda satu kondisi; kembalikan dengan menjalankan 02_view.sql versi lama dari Git.
    }
};
