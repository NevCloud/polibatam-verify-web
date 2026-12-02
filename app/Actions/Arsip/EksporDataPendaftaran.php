<?php

namespace App\Actions\Arsip;

use App\Exports\DataPendaftaranExport;
use App\Jobs\EksporLaporan;
use App\Models\User;
use App\Queries\DataPendaftaranQuery;
use App\Services\AuditLogger;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * FR-64, BR-67, AC-31.6–31.9 (K-37, K-38). Hanya Admin SILAU & Super Admin (rute + cek di sini).
 * File selalu ditulis ke disk `ekspor` (terpisah dari `arsip`) dan diunduh lewat tautan bertanda tangan 24 jam;
 * > BATAS_SINKRON baris → job EksporLaporan, tautan dikirim lewat notifikasi. Setiap ekspor tercatat di audit log.
 */
class EksporDataPendaftaran
{
    public const BATAS_SINKRON = 10000;

    public const FORMAT = ['xlsx', 'pdf'];

    /** Masa berlaku file & tautan ekspor dalam jam (BR-67, pengaturan `masa_berlaku_ekspor_jam`, AE-14). */
    public static function jamBerlaku(): int
    {
        return app(Pengaturan::class)->int('masa_berlaku_ekspor_jam');
    }

    public function __construct(private DataPendaftaranQuery $query, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $masukan  filter dari formulir
     * @param  list<int>|null  $ids  baris terpilih
     * @return string|null tautan unduh, atau null bila diproses di latar belakang
     */
    public function __invoke(array $masukan, ?array $ids, string $format, User $admin): ?string
    {
        abort_unless($admin->hasAnyRole(['admin_silau', 'super_admin']), 403); // BR-67, AC-31.8
        if (! in_array($format, self::FORMAT, true)) {
            throw ValidationException::withMessages(['format' => 'Pilih format Excel atau PDF.']);
        }
        $filter = DataPendaftaranQuery::bersihkan($masukan);
        $jumlah = $this->query->kueri($filter, $ids)->count();
        if ($jumlah === 0) {
            throw ValidationException::withMessages(['format' => 'Tidak ada data yang dapat diekspor.']);
        }
        $latar = $jumlah > self::BATAS_SINKRON;

        $this->audit->catat('ekspor_data_pendaftaran', 'pendaftaran', null, sesudah: [ // AC-31.7
            'format' => $format, 'filter' => array_filter($filter), 'baris_terpilih' => $ids === null ? null : count($ids),
            'jumlah_baris' => $jumlah, 'latar_belakang' => $latar,
        ], pelaku: $admin);

        if ($latar) {
            EksporLaporan::dispatch($filter, $ids, $format, $admin->id);

            return null;
        }

        return self::tautan($this->buat($filter, $ids, $format, $admin->id));
    }

    /**
     * Tulis file ke disk `ekspor`; dipakai juga job EksporLaporan.
     *
     * @param  array<string, string>  $filter
     * @param  list<int>|null  $ids
     */
    public function buat(array $filter, ?array $ids, string $format, int $adminId): string
    {
        $path = "{$adminId}/".Str::uuid().'/data-pendaftaran-'.Format::wib(now())->format('Ymd-His').".{$format}";
        $kolom = DataPendaftaranQuery::KOLOM_EKSPOR;

        if ($format === 'xlsx') {
            Excel::store(new DataPendaftaranExport($this->query->semua($filter, $ids), $kolom), $path, 'ekspor');
        } else {
            Storage::disk('ekspor')->put($path, Pdf::loadView('pdf.data-pendaftaran', [
                'kolom' => $kolom, 'baris' => $this->query->semua($filter, $ids), 'dicetak' => Format::tanggalJam(now()),
            ])->setPaper('a4', 'landscape')->output());
        }

        return $path;
    }

    public static function tautan(string $path): string
    {
        return URL::temporarySignedRoute('admin.data-pendaftaran.unduh', now()->addHours(self::jamBerlaku()), ['berkas' => $path]);
    }
}
