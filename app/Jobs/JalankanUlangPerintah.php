<?php

namespace App\Jobs;

use App\Services\PemantauJadwal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/** NFR-25: percobaan ulang otomatis proses terjadwal yang gagal (perintahnya idempoten). */
class JalankanUlangPerintah implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly string $perintah) {}

    public function handle(PemantauJadwal $pemantau): void
    {
        try {
            $kode = Artisan::call($this->perintah);
        } catch (Throwable) {
            $kode = 1;
        }

        $kode === 0 ? $pemantau->berhasil($this->perintah) : $pemantau->gagal($this->perintah);
    }
}
