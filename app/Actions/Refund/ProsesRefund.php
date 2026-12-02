<?php

namespace App\Actions\Refund;

use App\Actions\Pendaftaran\UnggahDokumen;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\States\Refund\Diproses;
use App\States\Refund\Ditolak;
use App\States\Refund\Selesai;
use App\Support\Ui\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * FR-43, FR-44, BR-49, BR-50, BR-51 (TRX-05). Semua perubahan di dalam kunci baris refund.
 * - isiRekening (pemilik): Menunggu Data Rekening → Diproses, nomor rekening terenkripsi (AC-19.1).
 * - cocokkan (Admin Keuangan/Super Admin): rincian bekas Menunggu Verifikasi wajib dicocokkan dengan mutasi;
 *   tidak ditemukan → dikecualikan + alasan; semua dikecualikan (Rp0) → Ditolak otomatis + notifikasi (K-34).
 * - selesai: hanya Diproses, tanpa rincian yang belum dicocokkan, wajib bukti transfer (BR-51).
 */
class ProsesRefund
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    /** @param  array{nama_bank: string, nomor_rekening: string, nama_pemilik_rekening: string}  $data */
    public function isiRekening(Refund $refund, array $data, User $pemilik): Refund
    {
        abort_unless($refund->user_id === $pemilik->id, 403); // BR-04

        return DB::transaction(function () use ($refund, $data, $pemilik) {
            $r = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
            if ($r->status->getValue() !== 'menunggu_data_rekening') {
                throw ValidationException::withMessages(['nomor_rekening' => 'Data rekening hanya dapat diisi saat refund berstatus Menunggu Data Rekening.']);
            }
            $r->forceFill(['nama_bank' => $data['nama_bank'], 'no_rekening_terenkripsi' => $data['nomor_rekening'], 'nama_pemilik_rekening' => $data['nama_pemilik_rekening']]);
            $r->status->transitionTo(Diproses::class);

            // Nomor rekening tidak dicatat (NFR-32): hanya bank & 4 digit terakhir.
            $this->audit->catat('isi_rekening_refund', 'refund', $r->id, sebelum: ['status' => 'menunggu_data_rekening'],
                sesudah: ['status' => 'diproses', 'bank' => $data['nama_bank'], 'akhiran' => substr($data['nomor_rekening'], -4)], pelaku: $pemilik);

            return $r;
        });
    }

    public function cocokkan(RefundItem $item, bool $ditemukan, ?string $alasan, User $admin): Refund
    {
        $alasan = trim((string) $alasan) ?: null;
        if (! $ditemukan && $alasan === null) {
            throw ValidationException::withMessages(['alasan' => 'Alasan wajib diisi bila pembayaran tidak ditemukan di mutasi rekening.']); // BR-49
        }

        $kabar = null;
        $r = DB::transaction(function () use ($item, $ditemukan, $alasan, $admin, &$kabar) {
            $r = Refund::whereKey($item->refund_id)->with('user')->lockForUpdate()->firstOrFail();
            $i = RefundItem::whereKey($item->id)->with('tagihan')->lockForUpdate()->firstOrFail();
            if ($r->sudahAkhir()) {
                throw ValidationException::withMessages(['alasan' => "Refund sudah berstatus {$r->status->label()}."]);
            }
            if (! $i->perluDicocokkan()) {
                throw ValidationException::withMessages(['alasan' => 'Rincian ini tidak perlu atau sudah dicocokkan.']);
            }

            $i->update(['disertakan' => $ditemukan, 'alasan_dikecualikan' => $ditemukan ? null : $alasan, 'dicocokkan_oleh' => $admin->id]);
            $r->nominal = (int) RefundItem::where('refund_id', $r->id)->where('disertakan', true)->sum('nominal_dasar');
            $r->save();
            $this->audit->catat('cocokkan_refund', 'refund', $r->id,
                sesudah: ['tagihan' => $i->tagihan->kode_referensi, 'ditemukan' => $ditemukan, 'nominal' => $r->nominal], alasan: $alasan, pelaku: $admin);

            if ($r->nominal === 0) { // seluruh rincian dikecualikan → Ditolak (BR-51, AC-20.6)
                $r->forceFill(['alasan_ditolak' => 'Seluruh pembayaran tidak ditemukan di mutasi rekening: '.$alasan, 'diproses_oleh' => $admin->id]);
                $sebelum = $r->status->getValue();
                $r->status->transitionTo(Ditolak::class);
                $this->audit->catat('refund_ditolak', 'refund', $r->id, sebelum: ['status' => $sebelum], sesudah: ['status' => 'ditolak'], alasan: $r->alasan_ditolak, pelaku: $admin);
                $kabar = [$r->user, 'Refund ditolak', "Refund {$r->kode()} ditolak: {$r->alasan_ditolak}"];
            }

            return $r;
        });

        if ($kabar) {
            $this->notifier->kirim($kabar[0], 'refund', $kabar[1], $kabar[2], route('refund.show', $r));
        }

        return $r;
    }

    public function selesai(Refund $refund, UploadedFile $bukti, User $admin): Refund
    {
        $ekstensi = $bukti->guessExtension() ?: $bukti->extension();
        $path = Storage::disk(UnggahDokumen::DISK)->putFileAs("refund/{$refund->id}", $bukti, Str::random(40).'.'.$ekstensi);

        try {
            $r = DB::transaction(function () use ($refund, $path, $admin) {
                $r = Refund::whereKey($refund->id)->with('user', 'items.tagihan')->lockForUpdate()->firstOrFail();
                if ($r->status->getValue() !== 'diproses') {
                    throw ValidationException::withMessages(['bukti' => 'Refund hanya dapat ditandai Selesai saat berstatus Diproses (data rekening sudah diisi).']);
                }
                if ($r->items->contains(fn (RefundItem $i) => $i->perluDicocokkan())) {
                    throw ValidationException::withMessages(['bukti' => 'Cocokkan dulu semua pembayaran yang belum terverifikasi dengan mutasi rekening.']); // BR-49, AC-20.4
                }

                $r->forceFill(['bukti_transfer_path' => $path, 'diproses_oleh' => $admin->id, 'selesai_pada' => now()]);
                $r->status->transitionTo(Selesai::class);
                $this->audit->catat('selesaikan_refund', 'refund', $r->id, sebelum: ['status' => 'diproses'], sesudah: ['status' => 'selesai', 'nominal' => $r->nominal], pelaku: $admin);

                return $r;
            });
        } catch (Throwable $e) {
            Storage::disk(UnggahDokumen::DISK)->delete($path);

            throw $e;
        }

        $this->notifier->kirim($r->user, 'refund', 'Refund selesai',
            "Refund {$r->kode()} sebesar ".Format::rupiah($r->nominal).' telah ditransfer ke rekening Anda.', route('refund.show', $r)); // AC-20.2

        return $r;
    }
}
