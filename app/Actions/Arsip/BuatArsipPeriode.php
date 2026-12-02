<?php

namespace App\Actions\Arsip;

use App\Actions\Periode\TutupPeriode;
use App\Exports\ArsipPeriodeExport;
use App\Models\ArsipPeriode;
use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use App\Queries\DataPendaftaranQuery;
use App\Services\AuditLogger;
use App\States\ArsipPeriode\Tersedia;
use App\Support\Ui\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * FR-65, BR-69, AC-32.1/32.2 (K-38, A-61): satu arsip .xlsx per periode yang ditutup — salinan beku pendaftaran (tanpa Draf,
 * NIK tersamar) + ringkasan per peminatan & status + jumlah Draf dibatalkan. Idempoten: baris UNIQUE per periode; yang sudah
 * Tersedia tidak pernah dibuat/ditimpa lagi (juga dijaga trigger `trg_arsip_periodes_kunci`). File write-once di disk `arsip`
 * (nama unik, tidak pernah menimpa), SHA-256 disimpan. Aksi sistem tercatat `buat_arsip_periode`.
 */
class BuatArsipPeriode
{
    public function __construct(private DataPendaftaranQuery $query, private AuditLogger $audit) {}

    public function __invoke(PeriodePendaftaran $periode): ArsipPeriode
    {
        $arsip = DB::transaction(function () use ($periode) {
            ArsipPeriode::query()->insertOrIgnore(['periode_pendaftaran_id' => $periode->id, 'status' => 'diproses', 'created_at' => now(), 'updated_at' => now()]);
            $a = ArsipPeriode::where('periode_pendaftaran_id', $periode->id)->lockForUpdate()->firstOrFail();
            if ($a->status->getValue() === 'diproses') {
                $a->increment('percobaan');
            }

            return $a;
        });
        if ($arsip->status->getValue() !== 'diproses') {
            return $arsip; // AC-32.2: sudah Tersedia → tidak dibuat ulang; Gagal → hanya lewat picu ulang Super Admin
        }

        $filter = DataPendaftaranQuery::bersihkan(['periode' => (string) $periode->id, 'urut' => 'nomor', 'arah' => 'asc']);
        $jumlah = $this->query->kueri($filter)->count();
        $ringkasan = $this->ringkasan($periode, $filter);
        $path = "periode-{$periode->id}/arsip-".Str::slug($periode->nama).'-'.Format::wib(now())->format('Ymd-His').'-'.Str::random(6).'.xlsx';

        Excel::store(new ArsipPeriodeExport($this->query->semua($filter), DataPendaftaranQuery::KOLOM_EKSPOR, $ringkasan['lembar']), $path, 'arsip');
        $isi = Storage::disk('arsip')->get($path);

        return DB::transaction(function () use ($arsip, $periode, $path, $isi, $jumlah, $ringkasan) {
            $a = ArsipPeriode::whereKey($arsip->id)->lockForUpdate()->firstOrFail();
            if ($a->status->getValue() !== 'diproses') {
                return $a; // proses lain menyelesaikan lebih dulu; file ini tidak dipakai
            }
            $a->fill([
                'path' => $path, 'nama_file' => basename($path), 'format' => 'xlsx', 'jumlah_baris' => $jumlah, 'ringkasan' => $ringkasan['data'],
                'ukuran_byte' => strlen((string) $isi), 'sha256' => hash('sha256', (string) $isi), 'dibuat_pada' => now(), 'galat_terakhir' => null,
            ]);
            $a->status->transitionTo(Tersedia::class);
            $this->audit->catat('buat_arsip_periode', 'arsip_periode', $a->id,
                sesudah: ['periode' => $periode->nama, 'jumlah_baris' => $jumlah, 'sha256' => $a->sha256, 'percobaan' => $a->percobaan]);

            return $a;
        });
    }

    /**
     * @param  array<string, string>  $filter
     * @return array{data: array<string, mixed>, lembar: list<list<string|int>>}
     */
    private function ringkasan(PeriodePendaftaran $periode, array $filter): array
    {
        $baris = $this->query->kueri($filter)->reorder()->groupBy('peminatan', 'status')->selectRaw('peminatan, status, COUNT(*) AS n')->get();
        $perPeminatan = $baris->groupBy('peminatan')->map(fn ($g) => (int) $g->sum('n'))->sortKeys()->all();
        $perStatus = $baris->groupBy('status')->map(fn ($g) => (int) $g->sum('n'))->all();
        $drafDibatalkan = Pendaftaran::where('status', 'dibatalkan')->where('alasan_batal', TutupPeriode::ALASAN_DRAF)
            ->whereHas('peminatanPeriode', fn ($q) => $q->where('periode_pendaftaran_id', $periode->id))->count(); // angka saja (BR-64)

        $lembar = [['Arsip periode', $periode->nama], ['Dibuat (WIB)', Format::tanggalJam(now())], ['Jumlah pendaftaran (tanpa Draf)', array_sum($perPeminatan)],
            ['Draf dibatalkan saat penutupan', $drafDibatalkan], [], ['Per peminatan', 'Jumlah']];
        foreach ($perPeminatan as $nama => $n) {
            $lembar[] = [$nama, $n];
        }
        $lembar[] = [];
        $lembar[] = ['Per status', 'Jumlah'];
        foreach (DataPendaftaranQuery::STATUS as $kode => $label) {
            $lembar[] = [$label, $perStatus[$kode] ?? 0];
        }

        return ['data' => ['per_peminatan' => $perPeminatan, 'per_status' => $perStatus, 'draf_dibatalkan' => $drafDibatalkan], 'lembar' => $lembar];
    }
}
