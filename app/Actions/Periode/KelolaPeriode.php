<?php

namespace App\Actions\Periode;

use App\Models\PeriodeAkademik;
use App\Models\PeriodePendaftaran;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Ui\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-50, BR-54, AC-25.1/25.2. Super Admin (rute). Tanggal diisi sebagai tanggal kalender WIB [ASUMSI A-97]:
 * periode pendaftaran dibuka 00.00 WIB tanggal mulai s.d. 23.59.59 WIB tanggal selesai (disimpan UTC).
 * - Selesai > mulai; periode pendaftaran tidak boleh tumpang-tindih (dicek di dalam kunci baris).
 * - Ubah: Dijadwalkan = semua isian; Dibuka = nama & tanggal selesai saja; Ditutup = tidak dapat diubah.
 * - Periode akademik: tidak boleh tumpang-tindih [ASUMSI A-97]; tidak dapat diubah setelah rollover-nya dijalankan.
 */
class KelolaPeriode
{
    public function __construct(private AuditLogger $audit, private BukaPeriode $buka) {}

    /** @param  array{nama: string, tanggal_mulai: string, tanggal_selesai: string}  $data */
    public function pendaftaran(array $data, ?PeriodePendaftaran $periode, User $admin): PeriodePendaftaran
    {
        $hasil = DB::transaction(function () use ($data, $periode, $admin) {
            $semua = PeriodePendaftaran::lockForUpdate()->get(); // tabel kecil: kunci semua → cek tumpang-tindih aman dari balapan
            $lama = $periode ? $semua->firstWhere('id', $periode->id) : null;
            if ($lama?->status === 'ditutup') {
                throw ValidationException::withMessages(['nama' => 'Periode yang sudah ditutup tidak dapat diubah.']);
            }

            $mulai = $lama?->status === 'dibuka' ? $lama->tanggal_mulai : Format::wib($data['tanggal_mulai'])->startOfDay()->utc();
            $selesai = Format::wib($data['tanggal_selesai'])->endOfDay()->utc();
            if ($selesai->lessThanOrEqualTo($mulai)) {
                throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai harus setelah tanggal mulai.']); // BR-54
            }
            if ($selesai->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai tidak boleh di masa lalu.']);
            }
            $bentrok = $semua->first(fn (PeriodePendaftaran $p) => $p->id !== $lama?->id
                && $p->tanggal_mulai->lessThan($selesai) && $p->tanggal_selesai->greaterThan($mulai));
            if ($bentrok) {
                throw ValidationException::withMessages(['tanggal_mulai' => "Tumpang-tindih dengan periode {$bentrok->nama} ("
                    .Format::tanggal($bentrok->tanggal_mulai).' – '.Format::tanggal($bentrok->tanggal_selesai).').']); // BR-54
            }

            $sebelum = $lama?->only(['nama', 'tanggal_mulai', 'tanggal_selesai', 'status']);
            $p = $lama ?? new PeriodePendaftaran(['status' => 'dijadwalkan']);
            $p->fill(['nama' => $data['nama'], 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai])->save();
            $this->audit->catat('simpan_periode_pendaftaran', 'periode_pendaftaran', $p->id, sebelum: $sebelum,
                sesudah: $p->only(['nama', 'tanggal_mulai', 'tanggal_selesai', 'status']), pelaku: $admin);

            return $p;
        });

        ($this->buka)(); // AC-25.3: tanggal mulai sudah lewat → langsung dibuka

        return $hasil->fresh() ?? $hasil;
    }

    /** @param  array{nama: string, tanggal_mulai: string, tanggal_selesai: string}  $data */
    public function akademik(array $data, ?PeriodeAkademik $periode, User $admin): PeriodeAkademik
    {
        return DB::transaction(function () use ($data, $periode, $admin) {
            $semua = PeriodeAkademik::lockForUpdate()->get();
            $lama = $periode ? $semua->firstWhere('id', $periode->id) : null;
            if ($lama?->rollover_dijalankan_pada) {
                throw ValidationException::withMessages(['nama' => 'Rollover periode ini sudah dijalankan; periode tidak dapat diubah.']);
            }

            $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
            $selesai = Carbon::parse($data['tanggal_selesai'])->startOfDay();
            if ($selesai->lessThanOrEqualTo($mulai)) {
                throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai harus setelah tanggal mulai.']);
            }
            $bentrok = $semua->first(fn (PeriodeAkademik $p) => $p->id !== $lama?->id
                && $p->tanggal_mulai->lessThanOrEqualTo($selesai) && $p->tanggal_selesai->greaterThanOrEqualTo($mulai));
            if ($bentrok) {
                throw ValidationException::withMessages(['tanggal_mulai' => "Tumpang-tindih dengan periode akademik {$bentrok->nama}."]);
            }

            $sebelum = $lama?->only(['nama', 'tanggal_mulai', 'tanggal_selesai']);
            $p = $lama ?? new PeriodeAkademik;
            $p->fill(['nama' => $data['nama'], 'tanggal_mulai' => $mulai->toDateString(), 'tanggal_selesai' => $selesai->toDateString()])->save();
            $this->audit->catat('simpan_periode_akademik', 'periode_akademik', $p->id, sebelum: $sebelum,
                sesudah: $p->only(['nama', 'tanggal_mulai', 'tanggal_selesai']), pelaku: $admin);

            return $p;
        });
    }
}
