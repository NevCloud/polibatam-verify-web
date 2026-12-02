<?php

namespace App\Console\Commands;

use App\Models\Tagihan;
use App\Services\Notifier;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * FR-53, BR-35, PRD P12 (`tagihan:kirim-pengingat`, harian 07.00 WIB): pengingat H-N (pengaturan `pengingat_tagihan_hari`,
 * bawaan [7, 1]) hanya untuk tagihan **Belum Bayar / Ditolak** yang **ber-jatuh tempo**. Tagihan tanpa jatuh tempo tidak
 * diingatkan (BR-35). Idempoten (NFR-25): satu pengingat per tagihan per hari walau perintah dijalankan ulang.
 */
class KirimPengingatTagihan extends Command
{
    protected $signature = 'tagihan:kirim-pengingat';

    protected $description = 'Mengirim pengingat H-N sebelum jatuh tempo tagihan yang belum dibayar';

    public function handle(Pengaturan $pengaturan, Notifier $notifier): int
    {
        $hariIni = Format::wib(now())->startOfDay();
        $tanggal = []; // tanggal jatuh tempo (WIB) => N hari lagi
        foreach ((array) $pengaturan->get('pengingat_tagihan_hari') as $n) {
            $tanggal[$hariIni->copy()->addDays((int) $n)->toDateString()] = (int) $n;
        }
        $terkirim = 0;

        $tagihan = Tagihan::with('user')->whereIn('status', ['belum_bayar', 'ditolak'])->whereNotNull('jatuh_tempo')
            ->whereIn('jatuh_tempo', array_keys($tanggal))->get();
        foreach ($tagihan as $t) {
            $sudah = DB::table('notifications')->where('notifiable_type', $t->user->getMorphClass())->where('notifiable_id', $t->user_id)
                ->where('created_at', '>=', $hariIni->copy()->utc())->where('data', 'like', '%"jenis":"pengingat_tagihan"%')
                ->where('data', 'like', '%'.$t->kode_referensi.'%')->exists();
            if ($sudah) {
                continue;
            }
            $sisa = $tanggal[$t->jatuh_tempo->toDateString()];
            $notifier->kirim($t->user, 'pengingat_tagihan', "Pengingat: tagihan jatuh tempo {$sisa} hari lagi",
                "Tagihan {$t->kode_referensi} ({$t->labelJenis()}) sebesar ".Format::rupiah($t->nominal_total)
                .' jatuh tempo '.Format::tanggal($t->jatuh_tempo).'. Transfer tepat sesuai nominal lalu unggah bukti.', route('tagihan.show', $t));
            $terkirim++;
        }
        Log::info('tagihan:kirim-pengingat selesai', ['terkirim' => $terkirim]);
        $this->info("{$terkirim} pengingat dikirim.");

        return self::SUCCESS;
    }
}
