<?php

namespace App\Jobs;

use App\Actions\Arsip\EksporDataPendaftaran;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** FR-64, AC-31.6: ekspor > 10.000 baris di latar belakang; tautan (berlaku 24 jam) dikirim lewat notifikasi. */
class EksporLaporan implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 900;

    /**
     * @param  array<string, string>  $filter
     * @param  list<int>|null  $ids
     */
    public function __construct(public readonly array $filter, public readonly ?array $ids, public readonly string $format, public readonly int $adminId) {}

    public function handle(EksporDataPendaftaran $ekspor, Notifier $notifier): void
    {
        $path = $ekspor->buat($this->filter, $this->ids, $this->format, $this->adminId);
        $admin = User::findOrFail($this->adminId);
        $notifier->kirim($admin, 'ekspor', 'Ekspor data pendaftaran siap',
            'File ekspor '.strtoupper($this->format).' sudah selesai dibuat. Tautan berlaku '.EksporDataPendaftaran::jamBerlaku().' jam.',
            EksporDataPendaftaran::tautan($path));
    }

    public function failed(Throwable $e): void
    {
        if ($admin = User::find($this->adminId)) {
            app(Notifier::class)->kirim($admin, 'ekspor', 'Ekspor data pendaftaran gagal', 'Ekspor tidak dapat diselesaikan. Silakan coba ekspor ulang.');
        }
    }
}
