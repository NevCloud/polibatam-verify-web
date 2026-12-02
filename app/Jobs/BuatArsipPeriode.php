<?php

namespace App\Jobs;

use App\Actions\Arsip\BuatArsipPeriode as Aksi;
use App\Models\ArsipPeriode;
use App\Models\PeriodePendaftaran;
use App\Services\Notifier;
use App\States\ArsipPeriode\Gagal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** FR-65, AC-32.6, A-61: pembuatan arsip di latar belakang, maksimal 3 percobaan; habis → Gagal + notifikasi Super Admin. */
class BuatArsipPeriode implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $timeout = 900;

    public function __construct(public readonly int $periodeId) {}

    public function handle(Aksi $buat): void
    {
        $buat(PeriodePendaftaran::findOrFail($this->periodeId));
    }

    public function failed(Throwable $e): void
    {
        $a = ArsipPeriode::where('periode_pendaftaran_id', $this->periodeId)->first();
        if ($a && $a->status->canTransitionTo(Gagal::class)) {
            $a->galat_terakhir = mb_substr($e->getMessage(), 0, 255);
            $a->status->transitionTo(Gagal::class);
        }
        $nama = PeriodePendaftaran::whereKey($this->periodeId)->value('nama') ?? "#{$this->periodeId}";
        app(Notifier::class)->kirimKePeran(['super_admin'], 'arsip', "Arsip periode {$nama} gagal dibuat",
            'Pembuatan arsip gagal setelah '.$this->tries.' percobaan: '.mb_substr($e->getMessage(), 0, 200).' Picu ulang dari halaman Arsip Periode.',
            route('admin.arsip-periode.index'));
    }
}
