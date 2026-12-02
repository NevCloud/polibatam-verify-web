<?php

namespace App\Console\Commands;

use App\Models\PeriodeAkademik;
use App\Services\Notifier;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * FR-58, BR-44, K-24 (`rollover:peringatan`, harian 08.00 WIB): periode akademik yang rollover-nya belum dijalankan dan
 * sudah memasuki H-`rollover_peringatan_hari` sebelum mulai → peringatan ke Super Admin, diulang tiap hari sampai dijalankan.
 * Berhenti setelah periode itu berakhir [ASUMSI A-97].
 */
class PeringatanRollover extends Command
{
    protected $signature = 'rollover:peringatan';

    protected $description = 'Peringatan Super Admin bila rollover periode akademik belum dijalankan pada H-14';

    public function handle(Pengaturan $pengaturan, Notifier $notifier): int
    {
        $hariIni = Format::wib(now())->startOfDay();
        $periode = PeriodeAkademik::whereNull('rollover_dijalankan_pada')
            ->where('tanggal_mulai', '<=', $hariIni->copy()->addDays($pengaturan->int('rollover_peringatan_hari'))->toDateString())
            ->where('tanggal_selesai', '>=', $hariIni->toDateString())->orderBy('tanggal_mulai')->get();

        foreach ($periode as $p) {
            $sisa = (int) Carbon::parse($hariIni->toDateString())->diffInDays($p->tanggal_mulai, false); // tanggal vs tanggal (tanpa selisih zona WIB)
            $notifier->kirimKePeran(['super_admin'], 'rollover', "Rollover {$p->nama} belum dijalankan",
                ($sisa > 0 ? "Semester dimulai {$sisa} hari lagi (" : 'Semester sudah dimulai (').Format::tanggal($p->tanggal_mulai)
                .'). Jalankan rollover agar tagihan semester terbit sebelum jatuh tempo.', route('admin.rollover.index', ['periode' => $p->id]));
        }
        Log::info('rollover:peringatan selesai', ['periode' => $periode->count()]);
        $this->info("{$periode->count()} peringatan rollover dikirim.");

        return self::SUCCESS;
    }
}
