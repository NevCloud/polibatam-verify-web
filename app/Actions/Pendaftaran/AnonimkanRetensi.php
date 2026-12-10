<?php

namespace App\Actions\Pendaftaran;

use App\Models\Pendaftaran;
use App\Models\Refund;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * NFR-13 (`retensi:anonimkan`, bulanan): pendaftaran berstatus akhir Dibatalkan yang melewati masa retensi
 * dianonimkan. Data pribadi formulir dikosongkan, berkas dokumen dihapus dari disk, nomor rekening refund final
 * dikosongkan. Tagihan (transaksi keuangan), riwayat append-only, dan arsip periode (K-38) tidak disentuh.
 * Idempoten: yang sudah dianonimkan tidak diproses lagi.
 */
class AnonimkanRetensi
{
    /** shortcut: masa retensi tetap 5 tahun (A-28, [ASUMSI] NFR-13); pindahkan ke `pengaturans` bila Polibatam menetapkan kebijakan retensi. */
    public const TAHUN_RETENSI = 5;

    public const PENANDA = '[dianonimkan]';

    private const KOLOM_PRIBADI = ['nik_terenkripsi', 'nik_hash', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'no_hp', 'alamat', 'asal_sekolah', 'tahun_lulus'];

    public function __construct(private AuditLogger $audit) {}

    /** @return int jumlah pendaftaran yang dianonimkan */
    public function __invoke(): int
    {
        $batas = now()->subYears(self::TAHUN_RETENSI);
        $jumlah = 0;

        foreach ($this->kandidat($batas)->pluck('id') as $id) {
            $jumlah += DB::transaction(function () use ($id, $batas) {
                $p = $this->kandidat($batas)->whereKey($id)->lockForUpdate()->first();
                if (! $p) {
                    return 0;
                }

                $p->forceFill(array_fill_keys(self::KOLOM_PRIBADI, null) + ['nama_lengkap' => self::PENANDA])->saveQuietly();

                Refund::where('pendaftaran_id', $p->id)->whereIn('status', ['selesai', 'ditolak'])
                    ->whereNotNull('no_rekening_terenkripsi')
                    ->update(['no_rekening_terenkripsi' => null, 'nama_pemilik_rekening' => self::PENANDA]);

                $this->audit->catat('anonimkan_retensi', 'pendaftaran', $p->id,
                    alasan: 'Masa retensi '.self::TAHUN_RETENSI.' tahun terlewati (NFR-13)');

                DB::afterCommit(fn () => Storage::disk(UnggahDokumen::DISK)->deleteDirectory("pendaftaran/{$p->id}"));

                return 1;
            });
        }

        return $jumlah;
    }

    /** @return Builder<Pendaftaran> */
    private function kandidat(\DateTimeInterface $batas): Builder
    {
        return Pendaftaran::where('status', 'dibatalkan')->where('updated_at', '<=', $batas)
            ->where(fn ($q) => $q->whereNull('nama_lengkap')->orWhere('nama_lengkap', '<>', self::PENANDA));
    }
}
