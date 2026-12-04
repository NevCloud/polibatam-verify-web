<?php

namespace App\Console\Commands;

use App\Actions\Arsip\EksporDataPendaftaran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * BR-67, AC-31.9, NFR-50 (`ekspor:bersihkan`, tiap jam): hapus file di disk `ekspor` yang berumur > 24 jam.
 * Hanya menyentuh disk `ekspor` — disk `arsip` dan basis data tidak pernah disentuh (K-38).
 */
class BersihkanEkspor extends Command
{
    protected $signature = 'ekspor:bersihkan';

    protected $description = 'Menghapus file ekspor sementara yang berumur lebih dari 24 jam';

    public function handle(): int
    {
        $disk = Storage::disk('ekspor');
        $batas = now()->subHours(EksporDataPendaftaran::jamBerlaku())->getTimestamp();
        $dihapus = 0;
        foreach ($disk->allFiles() as $berkas) {
            if ($disk->lastModified($berkas) <= $batas) {
                $disk->delete($berkas);
                $dihapus++;
            }
        }
        foreach (array_reverse($disk->allDirectories()) as $folder) { // folder kosong sisa ekspor
            if ($disk->allFiles($folder) === []) {
                $disk->deleteDirectory($folder);
            }
        }
        Log::info('ekspor:bersihkan selesai', ['dihapus' => $dihapus]);
        $this->info("{$dihapus} file ekspor dihapus.");

        return self::SUCCESS;
    }
}
