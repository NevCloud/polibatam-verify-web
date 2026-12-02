<?php

namespace App\Actions\Rollover;

use App\Models\PeriodeAkademik;
use Illuminate\Support\Facades\DB;

/**
 * FR-51, BR-45, AC-26.1, tabel transisi SRS §4.3, AD-08. Satu kueri (tanpa N+1) agar 5.000 peserta ≤ 30 detik (NFR-18).
 * Diproses: Peserta Didik Aktif / Belum Aktif. Tertahan tidak diproses (BR-46: kembali Aktif setelah Lunas, ikut rollover berikutnya).
 * - Dilewati (keputusan pemilik 30-11-2026, T-32): tagihan semester berjalannya milik periode tujuan atau sesudahnya
 *   (peserta baru mulai di periode itu). Tagihan tanpa periode akademik dianggap milik periode sebelumnya.
 * - Aktif N < D → naik (Belum Aktif N+1 + tagihan N+1); Aktif N = D → selesai; Belum Aktif → tertahan (tagihan N belum Lunas).
 */
class PratinjauRollover
{
    public const KATEGORI = ['naik' => 'Naik semester', 'selesai' => 'Selesai Masa Program', 'tertahan' => 'Tertahan', 'dilewati' => 'Dilewati (mulai di periode ini)'];

    /** @return array<string, list<array{id: int, npd: string, nama: string, peminatan: string, semester: int, durasi: int, status: string, tagihan: string|null}>> */
    public function __invoke(PeriodeAkademik $tujuan, bool $kunci = false): array
    {
        $kueri = DB::table('peserta_didiks as pd')
            ->join('users as u', 'u.id', '=', 'pd.user_id')
            ->join('pendaftarans as p', 'p.id', '=', 'pd.pendaftaran_id')
            ->join('peminatan_periodes as pp', 'pp.id', '=', 'p.peminatan_periode_id')
            ->join('peminatans as m', 'm.id', '=', 'pp.peminatan_id')
            ->leftJoin('tagihans as t', fn ($j) => $j->on('t.peserta_didik_id', '=', 'pd.id')->whereColumn('t.semester_ke', 'pd.semester_berjalan')
                ->where('t.status', '<>', 'dibatalkan'))
            ->leftJoin('periode_akademiks as pa', 'pa.id', '=', 't.periode_akademik_id')
            ->whereIn('pd.status', ['aktif', 'belum_aktif'])
            ->orderBy('pd.npd')
            ->select('pd.id', 'pd.npd', 'pd.status', 'pd.semester_berjalan', 'pd.durasi_semester', 'u.name', 'm.nama as peminatan', 't.status as status_tagihan', 'pa.tanggal_mulai as mulai_tagihan');
        if ($kunci) {
            $kueri->lockForUpdate(); // JalankanRollover: baris peserta dikunci sampai commit
        }

        $hasil = array_fill_keys(array_keys(self::KATEGORI), []);
        $mulaiTujuan = $tujuan->tanggal_mulai->toDateString();
        foreach ($kueri->get() as $r) {
            $kategori = match (true) {
                $r->mulai_tagihan !== null && $r->mulai_tagihan >= $mulaiTujuan => 'dilewati',
                $r->status === 'belum_aktif' => 'tertahan',
                $r->semester_berjalan >= $r->durasi_semester => 'selesai',
                default => 'naik',
            };
            $hasil[$kategori][] = [
                'id' => (int) $r->id, 'npd' => $r->npd, 'nama' => $r->name, 'peminatan' => $r->peminatan,
                'semester' => (int) $r->semester_berjalan, 'durasi' => (int) $r->durasi_semester, 'status' => $r->status,
                'tagihan' => $r->status_tagihan,
            ];
        }

        return $hasil;
    }
}
