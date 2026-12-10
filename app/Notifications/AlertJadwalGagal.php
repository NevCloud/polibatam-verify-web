<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** NFR-25: alert ke tim teknis setelah 3 kegagalan berturut-turut proses terjadwal. */
class AlertJadwalGagal extends Notification
{
    public function __construct(public readonly string $perintah, public readonly int $jumlah) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[Polibatam Verify] Proses terjadwal gagal: '.$this->perintah)
            ->line("Proses terjadwal `{$this->perintah}` gagal {$this->jumlah} kali berturut-turut.")
            ->line('Percobaan ulang otomatis dihentikan sampai jadwal berikutnya. Periksa log aplikasi dan antrean.');
    }
}
