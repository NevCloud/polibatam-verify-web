<?php

namespace App\Support\Ui;

use App\Models\Refund;
use App\Models\RefundItem;

/** Data tampilan refund yang sama untuk HW-19 (peserta) dan HW-30/31 (Admin Keuangan). Nomor rekening selalu tersamar (BR-50). */
final class TampilanRefund
{
    /** Butuh relasi: pendaftaran.peminatanPeriode.peminatan, user. */
    public static function sebab(Refund $r): string
    {
        $pp = $r->pendaftaran->peminatanPeriode;
        $dasar = $pp->dasar_pembatalan === 'kuota_minimum' ? ' (kuota minimum tidak terpenuhi)' : ($pp->dasar_pembatalan === 'kesepakatan' ? ' (kesepakatan terbaru)' : '');

        return "Peminatan {$pp->peminatan->nama} dibatalkan{$dasar}";
    }

    /** @return array<string, mixed> */
    public static function baris(Refund $r, string $rute): array
    {
        return [
            'id' => $r->id,
            'kode' => $r->kode(),
            'penerima' => $r->user->name,
            'sebab' => self::sebab($r),
            'nominal' => Format::rupiah($r->nominal),
            'rekening' => $r->nama_bank ? $r->nama_bank.' '.$r->rekeningTersamar() : '—',
            'status' => $r->status->label(),
            'diperbarui' => Format::tanggal($r->updated_at),
            'href' => route($rute, $r),
        ];
    }

    /**
     * Rincian tagihan: disertakan/dikecualikan + alasan; `perlu_dicocokkan` untuk BR-49.
     *
     * @return list<array<string, mixed>>
     */
    public static function rincian(Refund $r): array
    {
        return $r->items->map(fn (RefundItem $i) => [
            'id' => $i->id,
            'tagihan' => $i->tagihan->kode_referensi.' · '.$i->tagihan->labelJenis(),
            'nominal' => Format::rupiah($i->nominal_dasar),
            'lunas' => $i->tagihan->lunas_pada ? Format::tanggal($i->tagihan->lunas_pada) : null,
            'perlu_dicocokkan' => $i->perluDicocokkan(),
            'keputusan' => $i->perluDicocokkan() ? 'Perlu dicocokkan' : ($i->disertakan ? 'Disertakan' : 'Dikecualikan'),
            'alasan' => $i->alasan_dikecualikan ?? ($i->tagihan->status->getValue() === 'lunas' ? 'Lunas terverifikasi' : ($i->dicocokkan_oleh ? 'Ditemukan di mutasi' : 'Bukti belum terverifikasi')),
        ])->all();
    }
}
