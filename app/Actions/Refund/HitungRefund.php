<?php

namespace App\Actions\Refund;

use App\Models\Pendaftaran;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\Tagihan;

/**
 * FR-42, FR-62, BR-48, BR-63 (class diagram `HitungRefund`): kumpulkan tagihan Lunas & Menunggu Verifikasi
 * yang belum pernah menjadi rincian refund lain → satu refund baru (Menunggu Data Rekening).
 * Nominal = jumlah nominal DASAR (tanpa kode unik, K-09/K-19). Dipanggil di dalam transaksi pemanggil,
 * SEBELUM tagihan Menunggu Verifikasi dibatalkan. UNIQUE refund_items.tagihan_id = pengaman terakhir (CC-04).
 */
class HitungRefund
{
    public function buat(Pendaftaran $p, string $sebab): ?Refund
    {
        $tagihan = Tagihan::where('pendaftaran_id', $p->id)->whereIn('status', ['lunas', 'menunggu_verifikasi'])
            ->whereNotExists(fn ($q) => $q->from('refund_items')->whereColumn('refund_items.tagihan_id', 'tagihans.id'))
            ->orderBy('id')->lockForUpdate()->get();
        if ($tagihan->isEmpty()) {
            return null; // belum membayar apa pun → tidak ada refund (BR-47)
        }

        $refund = Refund::create([
            'pendaftaran_id' => $p->id, 'user_id' => $p->user_id, 'sebab' => $sebab, 'nominal' => (int) $tagihan->sum('nominal_dasar'),
        ]);
        $tagihan->each(fn (Tagihan $t) => RefundItem::create([
            'refund_id' => $refund->id, 'tagihan_id' => $t->id, 'nominal_dasar' => $t->nominal_dasar, 'disertakan' => true,
        ]));

        return $refund;
    }
}
