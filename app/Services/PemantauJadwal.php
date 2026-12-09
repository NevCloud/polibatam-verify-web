<?php

namespace App\Services;

use App\Jobs\JalankanUlangPerintah;
use App\Notifications\AlertJadwalGagal;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * NFR-25: proses terjadwal dicoba ulang otomatis bila gagal, dan tim teknis diberi alert
 * setelah 3 kegagalan berturut-turut. Hitungan direset saat eksekusi berhasil.
 */
class PemantauJadwal
{
    public const BATAS_ALERT = 3;

    public const JEDA_ULANG_MENIT = 5;

    public function pasang(Event $event, string $perintah): Event
    {
        return $event->onSuccess(fn () => $this->berhasil($perintah))
            ->onFailure(fn () => $this->gagal($perintah));
    }

    public function berhasil(string $perintah): void
    {
        Cache::forget($this->kunci($perintah));
    }

    public function gagal(string $perintah): int
    {
        Cache::add($this->kunci($perintah), 0, now()->addDays(7));
        $ke = (int) Cache::increment($this->kunci($perintah));

        Log::error("Proses terjadwal {$perintah} gagal ({$ke}x berturut-turut).");

        if ($ke < self::BATAS_ALERT) {
            JalankanUlangPerintah::dispatch($perintah)->delay(now()->addMinutes(self::JEDA_ULANG_MENIT));
        } elseif ($ke === self::BATAS_ALERT) {
            $this->alert($perintah, $ke);
        }

        return $ke;
    }

    public function jumlahGagal(string $perintah): int
    {
        return (int) Cache::get($this->kunci($perintah), 0);
    }

    private function alert(string $perintah, int $ke): void
    {
        Log::critical("ALERT NFR-25: {$perintah} gagal {$ke}x berturut-turut.");
        $email = config('services.alert_teknis.email');
        if (! $email) {
            return;
        }

        try {
            // Dikirim langsung, bukan lewat antrean: antrean bisa jadi sumber kegagalannya.
            Notification::route('mail', $email)->notifyNow(new AlertJadwalGagal($perintah, $ke));
        } catch (Throwable $e) {
            Log::critical('Alert NFR-25 tidak terkirim: '.$e->getMessage());
        }
    }

    private function kunci(string $perintah): string
    {
        return 'jadwal_gagal:'.$perintah;
    }
}
