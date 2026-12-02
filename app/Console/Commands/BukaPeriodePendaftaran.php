<?php

namespace App\Console\Commands;

use App\Actions\Periode\BukaPeriode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** FR-50, AC-25.3: terjadwal tiap 15 menit (routes/console.php), pasangan `periode:tutup`. */
class BukaPeriodePendaftaran extends Command
{
    protected $signature = 'periode:buka';

    protected $description = 'Membuka periode pendaftaran terjadwal yang tanggal mulainya sudah tercapai';

    public function handle(BukaPeriode $buka): int
    {
        $jumlah = $buka();
        Log::info('periode:buka selesai', ['periode_dibuka' => $jumlah]);
        $this->info("{$jumlah} periode dibuka.");

        return self::SUCCESS;
    }
}
