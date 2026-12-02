<?php

namespace App\Queries;

use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use App\Services\NikHasher;
use App\Support\Ui\Format;
use App\Support\Ui\StatusBadge;
use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * HW-22, FR-63, FR-64, BR-64, BR-67 (PRD P11): daftar pendaftaran lewat koneksi `mysql_report` (pv_report, SELECT pada VIEW)
 * dan VIEW `v_data_pendaftaran` yang sudah membuang Draf. Data VIEW tanpa NIK: NIK tersamar & pencarian NIK (hash) dibaca
 * lewat pv_app dengan scope `untukAdmin()` hanya untuk id yang relevan. Draf hanya dihitung sebagai angka (AC-31.2).
 */
class DataPendaftaranQuery
{
    public const PER_HALAMAN = 20;

    public const STATUS = ['diajukan' => 'Diajukan', 'perlu_revisi' => 'Perlu Revisi', 'masuk_kuota' => 'Masuk Kuota', 'npd_terbit' => 'NPD Terbit', 'dibatalkan' => 'Dibatalkan'];

    /** Kolom urut yang diizinkan → kolom VIEW. */
    public const URUT = ['nomor' => 'nomor_pendaftaran', 'nama' => 'nama_lengkap', 'peminatan' => 'peminatan', 'waktu' => 'waktu_pengajuan', 'status' => 'status'];

    public function __construct(private NikHasher $nik) {}

    /**
     * @param  array<string, mixed>  $masukan
     * @return array{periode: string, track: string, peminatan: string, status: string, dari: string, sampai: string, q: string, urut: string, arah: string}
     */
    public static function bersihkan(array $masukan): array
    {
        $f = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $masukan + array_fill_keys(['periode', 'track', 'peminatan', 'status', 'dari', 'sampai', 'q', 'urut', 'arah'], ''));
        $tanggal = fn (string $t) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) ? $t : '';

        return [
            'periode' => ctype_digit($f['periode']) ? $f['periode'] : '',
            'track' => mb_substr($f['track'], 0, 20), 'peminatan' => mb_substr($f['peminatan'], 0, 20),
            'status' => isset(self::STATUS[$f['status']]) ? $f['status'] : '',
            'dari' => $tanggal($f['dari']), 'sampai' => $tanggal($f['sampai']),
            'q' => mb_substr($f['q'], 0, 100),
            'urut' => isset(self::URUT[$f['urut']]) ? $f['urut'] : 'waktu',
            'arah' => $f['arah'] === 'asc' ? 'asc' : 'desc',
        ];
    }

    /**
     * @param  array<string, string>  $filter  hasil bersihkan()
     * @param  list<int>|null  $ids  baris terpilih (ekspor baris terpilih, AC-31.5)
     */
    public function kueri(array $filter, ?array $ids = null): Builder
    {
        $q = DB::connection('mysql_report')->table('v_data_pendaftaran');
        $nikCari = preg_replace('/\D/', '', $filter['q']);

        return $q->whereNotNull('waktu_pengajuan') // Draf yang dibatalkan saat penutupan tidak pernah diajukan (BR-64, T-35)
            ->when($filter['periode'] !== '', fn (Builder $b) => $b->where('periode_pendaftaran_id', (int) $filter['periode']))
            ->when($filter['track'] !== '', fn (Builder $b) => $b->where('kode_track', $filter['track']))
            ->when($filter['peminatan'] !== '', fn (Builder $b) => $b->where('kode_peminatan', $filter['peminatan']))
            ->when($filter['status'] !== '', fn (Builder $b) => $b->where('status', $filter['status']))
            ->when($filter['dari'] !== '', fn (Builder $b) => $b->where('waktu_pengajuan', '>=', Format::wib($filter['dari'])->startOfDay()->utc()))
            ->when($filter['sampai'] !== '', fn (Builder $b) => $b->where('waktu_pengajuan', '<=', Format::wib($filter['sampai'])->endOfDay()->utc()))
            ->when($filter['q'] !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w->where('nama_lengkap', 'like', '%'.addcslashes($filter['q'], '%_\\').'%')
                ->orWhere('nomor_pendaftaran', 'like', '%'.addcslashes(strtoupper($filter['q']), '%_\\').'%')
                ->when(strlen($nikCari) === 16, fn (Builder $n) => $n->orWhereIn('pendaftaran_id', // BR-62: NIK dicocokkan lewat hash
                    Pendaftaran::untukAdmin()->where('nik_hash', $this->nik->hash($nikCari))->pluck('id')->all()))))
            ->when($ids !== null, fn (Builder $b) => $b->whereIn('pendaftaran_id', $ids ?: [0]))
            ->orderBy(self::URUT[$filter['urut']], $filter['arah'])->orderBy('pendaftaran_id', $filter['arah']);
    }

    /**
     * @param  array<string, mixed>  $masukan
     * @return array<string, mixed> data halaman HW-22
     */
    public function halaman(array $masukan, int $halaman): array
    {
        $filter = self::bersihkan($masukan);
        $hasil = $this->kueri($filter)->paginate(self::PER_HALAMAN, ['*'], 'halaman', max(1, $halaman))->withQueryString();
        $nik = $this->nikTersamar(array_column($hasil->items(), 'pendaftaran_id'));
        $periode = $filter['periode'] !== '' ? PeriodePendaftaran::find((int) $filter['periode']) : null;

        return [
            'filter' => $filter,
            'baris' => array_map(fn ($r) => self::baris($r, $nik[$r->pendaftaran_id] ?? '—'), $hasil->items()),
            'total' => $hasil->total(),
            'paginasi' => $hasil,
            'draf' => $periode ? Pendaftaran::where('status', 'draf') // AC-31.2: hanya angka, tanpa identitas
                ->whereHas('peminatanPeriode', fn ($b) => $b->where('periode_pendaftaran_id', $periode->id))->count() : null,
            'periodeTersedia' => PeriodePendaftaran::orderByDesc('tanggal_mulai')->pluck('nama', 'id')->all(),
            'trackTersedia' => DB::table('tracks')->orderBy('nama')->pluck('nama', 'kode')->all(),
            'peminatanTersedia' => DB::table('peminatans')->orderBy('nama')->pluck('nama', 'kode')->all(),
            'statusTersedia' => self::STATUS,
        ];
    }

    /**
     * Baris ekspor/arsip per 1.000 (FR-64, BR-67: NIK tersamar, tanpa rekening & berkas).
     *
     * @param  array<string, string>  $filter
     * @param  list<int>|null  $ids
     * @return Generator<int, array<string, string>>
     */
    public function semua(array $filter, ?array $ids = null): Generator
    {
        $kueri = $this->kueri($filter, $ids);
        for ($halaman = 1; ; $halaman++) { // urutan stabil (tie-breaker pendaftaran_id) → paging aman
            $potong = (clone $kueri)->forPage($halaman, 1000)->get();
            $nik = $this->nikTersamar($potong->pluck('pendaftaran_id')->all());
            foreach ($potong as $r) {
                yield self::kolomEkspor($r, $nik[$r->pendaftaran_id] ?? '—');
            }
            if ($potong->count() < 1000) {
                return;
            }
        }
    }

    /** Judul kolom ekspor/arsip = kunci kolomEkspor(), urutan sama. */
    public const KOLOM_EKSPOR = ['Nomor pendaftaran', 'Nama', 'NIK', 'Track', 'Peminatan', 'Periode', 'Waktu pengajuan (WIB)', 'Status', 'NPD', 'Alasan batal'];

    /** @return array<string, string> */
    public static function kolomEkspor(object $r, string $nik): array
    {
        return [
            'Nomor pendaftaran' => $r->nomor_pendaftaran, 'Nama' => (string) $r->nama_lengkap, 'NIK' => $nik,
            'Track' => $r->track, 'Peminatan' => $r->peminatan, 'Periode' => $r->periode,
            'Waktu pengajuan (WIB)' => $r->waktu_pengajuan ? Format::wib($r->waktu_pengajuan)->format('Y-m-d H:i') : '',
            'Status' => self::STATUS[$r->status] ?? $r->status, 'NPD' => (string) $r->npd, 'Alasan batal' => (string) $r->alasan_batal,
        ];
    }

    /** @return array<string, mixed> */
    private static function baris(object $r, string $nik): array
    {
        $status = self::STATUS[$r->status] ?? $r->status;

        return [
            'id' => (int) $r->pendaftaran_id, 'nomor' => $r->nomor_pendaftaran, 'nama' => $r->nama_lengkap ?: '—', 'nik' => $nik,
            'track' => $r->track, 'peminatan' => $r->peminatan,
            'waktu' => $r->waktu_pengajuan ? Format::tanggalJam($r->waktu_pengajuan) : '—',
            'status' => $status, 'nada' => StatusBadge::nada($status),
            'href' => route('admin.data-pendaftaran.show', $r->nomor_pendaftaran),
        ];
    }

    /**
     * @param  list<int|string>  $ids
     * @return array<int, string>
     */
    private function nikTersamar(array $ids): array
    {
        return $ids ? Pendaftaran::untukAdmin()->whereIn('id', $ids)->get(['id', 'nik_terenkripsi'])
            ->mapWithKeys(fn (Pendaftaran $p) => [$p->id => NikHasher::samarkan($p->nik_terenkripsi)])->all() : [];
    }
}
