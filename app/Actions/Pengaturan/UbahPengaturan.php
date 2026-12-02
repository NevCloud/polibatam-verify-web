<?php

namespace App\Actions\Pengaturan;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Pengaturan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HW-47, NFR-40, AE-14: Super Admin mengubah parameter bisnis di `pengaturans`; berlaku langsung tanpa ubah kode.
 * Hanya kunci di DEFINISI yang dapat diubah (penghitung `urut_*` tidak; `kode_unik_rentang` dikunci keputusan T-33).
 * Setiap perubahan tercatat `ubah_pengaturan` (sebelum/sesudah per kunci).
 */
class UbahPengaturan
{
    /** @var array<string, array{label: string, jenis: string, min?: int, maks?: int, satuan?: string}> */
    public const DEFINISI = [
        'batas_pelunasan_formulir_hari' => ['label' => 'Batas pelunasan tagihan formulir setelah Masuk Kuota', 'jenis' => 'int', 'min' => 1, 'maks' => 60, 'satuan' => 'hari'],
        'jatuh_tempo_semester_hari_sebelum' => ['label' => 'Jatuh tempo tagihan semester sebelum semester dimulai', 'jenis' => 'int', 'min' => 1, 'maks' => 60, 'satuan' => 'hari'],
        'pengingat_tagihan_hari' => ['label' => 'Jadwal pengingat tagihan sebelum jatuh tempo (pisahkan dengan koma)', 'jenis' => 'daftar', 'min' => 0, 'maks' => 60, 'satuan' => 'hari'],
        'rollover_peringatan_hari' => ['label' => 'Peringatan rollover belum dijalankan', 'jenis' => 'int', 'min' => 1, 'maks' => 60, 'satuan' => 'hari sebelum semester'],
        'ukuran_maks_unggah_kb' => ['label' => 'Ukuran maksimum berkas unggahan (PDF/JPG/PNG)', 'jenis' => 'int', 'min' => 256, 'maks' => 10240, 'satuan' => 'KB'],
        'login_batas_gagal' => ['label' => 'Kunci akun setelah gagal login berturut-turut', 'jenis' => 'int', 'min' => 3, 'maks' => 20, 'satuan' => 'kali'],
        'login_kunci_menit' => ['label' => 'Lama akun terkunci', 'jenis' => 'int', 'min' => 1, 'maks' => 1440, 'satuan' => 'menit'],
        'sesi_admin_menit' => ['label' => 'Sesi admin berakhir bila tidak aktif', 'jenis' => 'int', 'min' => 5, 'maks' => 240, 'satuan' => 'menit'],
        'sesi_peserta_menit' => ['label' => 'Sesi peserta berakhir bila tidak aktif', 'jenis' => 'int', 'min' => 5, 'maks' => 480, 'satuan' => 'menit'],
        'masa_berlaku_ekspor_jam' => ['label' => 'Masa berlaku file & tautan ekspor', 'jenis' => 'int', 'min' => 1, 'maks' => 168, 'satuan' => 'jam'],
        'format_npd' => ['label' => 'Format Nomor Peserta Didik (sementara, BR-41)', 'jenis' => 'npd'],
    ];

    public const PENANDA_NPD = ['{KODE_PEMINATAN}', '{TAHUN}', '{URUT4}'];

    public function __construct(private AuditLogger $audit, private Pengaturan $pengaturan) {}

    /**
     * @param  array<string, mixed>  $masukan  kunci => isian formulir (string)
     * @return int jumlah parameter yang berubah
     */
    public function __invoke(array $masukan, User $admin): int
    {
        abort_unless($admin->hasRole('super_admin'), 403);
        $baru = [];
        $galat = [];
        foreach (array_intersect_key($masukan, self::DEFINISI) as $kunci => $isi) {
            try {
                $baru[$kunci] = self::bersihkan($kunci, trim((string) $isi));
            } catch (\InvalidArgumentException $e) {
                $galat["nilai.{$kunci}"] = $e->getMessage();
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        $jumlah = DB::transaction(function () use ($baru, $admin) {
            $lama = DB::table('pengaturans')->whereIn('kunci', array_keys($baru))->lockForUpdate()->pluck('nilai', 'kunci')
                ->map(fn (string $j) => json_decode($j, true, flags: JSON_THROW_ON_ERROR));
            $n = 0;
            foreach ($baru as $kunci => $nilai) {
                if (! $lama->has($kunci) || $lama[$kunci] === $nilai) {
                    continue;
                }
                DB::table('pengaturans')->where('kunci', $kunci)->update([
                    'nilai' => json_encode($nilai, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'diubah_oleh' => $admin->id, 'updated_at' => now(),
                ]);
                $this->audit->catat('ubah_pengaturan', 'pengaturan', null, sebelum: [$kunci => $lama[$kunci]], sesudah: [$kunci => $nilai], pelaku: $admin);
                $n++;
            }

            return $n;
        });
        $this->pengaturan->segarkan(); // berlaku langsung (NFR-40)

        return $jumlah;
    }

    /** Ubah isian formulir menjadi nilai JSON yang sah, atau lempar pesan galat. */
    public static function bersihkan(string $kunci, string $isi): mixed
    {
        $d = self::DEFINISI[$kunci];
        $angka = function (string $s) use ($d): int {
            if (! preg_match('/^\d+$/', $s) || (int) $s < $d['min'] || (int) $s > $d['maks']) {
                throw new \InvalidArgumentException("{$d['label']}: isi bilangan bulat {$d['min']}–{$d['maks']}.");
            }

            return (int) $s;
        };

        return match ($d['jenis']) {
            'int' => $angka($isi),
            'daftar' => (function () use ($isi, $angka, $d) {
                $n = array_values(array_unique(array_map($angka, array_filter(array_map('trim', explode(',', $isi)), fn ($s) => $s !== ''))));
                if ($n === [] || count($n) > 5) {
                    throw new \InvalidArgumentException("{$d['label']}: isi 1–5 angka, mis. 7, 1.");
                }
                rsort($n);

                return $n;
            })(),
            'npd' => (function () use ($isi) {
                $contoh = strtr($isi, ['{KODE_PEMINATAN}' => 'TRPF', '{TAHUN}' => '2026', '{URUT4}' => '0001']);
                if (! str_contains($isi, '{URUT4}') || ! preg_match('/^[A-Za-z0-9{}_.\-\/]+$/', $isi) || preg_match('/\{(?!KODE_PEMINATAN\}|TAHUN\}|URUT4\})/', $isi) || strlen($contoh) > 30) {
                    throw new \InvalidArgumentException('Format NPD wajib memuat {URUT4}, hanya boleh penanda {KODE_PEMINATAN}, {TAHUN}, {URUT4}, huruf/angka/-/./_, dan hasilnya ≤ 30 karakter.');
                }

                return $isi;
            })(),
        };
    }
}
