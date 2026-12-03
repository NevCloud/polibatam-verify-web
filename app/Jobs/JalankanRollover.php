<?php

namespace App\Jobs;

use App\Actions\Rollover\JalankanRollover as Aksi;
use App\Models\PeriodeAkademik;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * K-35 (A-51): rollover sebagai job antrean. Super Admin langsung menerima "sedang diproses"; hasil lewat notifikasi.
 * Tanpa percobaan ulang otomatis: rollover atomik, jadi kegagalan berarti tidak ada yang berubah dan Super Admin menjalankan ulang.
 * Penanda "sedang diproses" di cache mencegah dua job antre untuk periode yang sama.
 */
class JalankanRollover implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900; // NFR-18: 5.000 peserta ≤ 10 menit

    public function __construct(public readonly int $periodeId, public readonly int $adminId) {}

    public static function kunciProses(int $periodeId): string
    {
        return "rollover:diproses:{$periodeId}";
    }

    public static function kunciGagal(int $periodeId): string
    {
        return "rollover:gagal:{$periodeId}";
    }

    public function handle(Aksi $rollover, Notifier $notifier): void
    {
        $periode = PeriodeAkademik::findOrFail($this->periodeId);
        $admin = User::findOrFail($this->adminId);
        try {
            $r = $rollover($periode, $admin);
            $notifier->kirim($admin, 'rollover', "Rollover {$periode->nama} selesai",
                "Naik semester {$r['naik']}, Selesai Masa Program {$r['selesai']}, Tertahan {$r['tertahan']}, dilewati {$r['dilewati']}; {$r['tagihan_terbit']} tagihan terbit.",
                route('admin.rollover.index', ['periode' => $periode->id]));
        } finally {
            Cache::forget(self::kunciProses($this->periodeId));
        }
    }

    public function failed(Throwable $e): void
    {
        Cache::forget(self::kunciProses($this->periodeId));
        Cache::put(self::kunciGagal($this->periodeId), mb_substr($e->getMessage(), 0, 300), now()->addDay());
        $admin = User::find($this->adminId);
        if ($admin) {
            app(Notifier::class)->kirim($admin, 'rollover', 'Rollover gagal — tidak ada perubahan',
                'Rollover dibatalkan seluruhnya (rollback): '.mb_substr($e->getMessage(), 0, 300), route('admin.rollover.index', ['periode' => $this->periodeId]));
        }
    }
}
