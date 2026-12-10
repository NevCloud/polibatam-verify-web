<?php

namespace Database\Seeders;

use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\AuditLogger;
use App\Services\NikHasher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Data dummy untuk semua tabel domain. Hanya boleh dijalankan di lingkungan lokal.
 *
 * Jalankan setelah migrasi dengan:
 * php artisan db:seed --database=mysql_migrator --class=Database\Seeders\DummyDataSeeder
 */
class DummyDataSeeder extends Seeder
{
    private Carbon $now;

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, object> */
    private array $peminatans = [];

    /** @var array<string, object> */
    private array $tarifs = [];

    /** @var array<string, int> */
    private array $rekening = [];

    /** @var array<string, int> */
    private array $pendaftarans = [];

    /** @var array<string, int> */
    private array $pesertaDidiks = [];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DummyDataSeeder hanya dapat dijalankan dengan APP_ENV=local.');
        }

        $this->now = now('UTC');
        $this->siapkanDataAwal();

        DB::transaction(function (): void {
            $this->seedUsers();
            $this->seedMaster();
            $this->seedPeriode();
            $this->seedPendaftaranDanDokumen();
            $this->seedPesertaDidik();
            $this->seedTagihanDanBukti();
            $this->seedRefund();
            $this->seedArsip();
            $this->seedCms();
            $this->seedNotifikasi();
        });

        $this->seedAudit();

        $this->command?->info('Data dummy lokal berhasil disiapkan. Akun uji memakai password: Uji12345!');
    }

    private function siapkanDataAwal(): void
    {
        $jumlahRole = DB::table('roles')->count();

        if ($jumlahRole === 0) {
            $this->call(DatabaseSeeder::class);
        } elseif ($jumlahRole < 5 || ! DB::table('permissions')->exists()) {
            throw new RuntimeException('Data awal tidak lengkap. Periksa roles dan permissions sebelum menjalankan seeder dummy.');
        }
    }

    private function seedUsers(): void
    {
        $akun = [
            'super_admin' => ['Super Admin Demo', 'superadmin@polibatam-verify.test'],
            'admin_silau' => ['Admin SILAU Demo', 'silau@polibatam-verify.test'],
            'admin_keuangan' => ['Admin Keuangan Demo', 'keuangan@polibatam-verify.test'],
            'admin_track' => ['Admin Track Demo', 'track@polibatam-verify.test'],
            'draft' => ['Alya Putri', 'peserta1@contoh.test'],
            'diajukan' => ['Bima Saputra', 'peserta2@contoh.test'],
            'revisi' => ['Citra Maharani', 'peserta3@contoh.test'],
            'kuota_menunggu' => ['Deni Pratama', 'peserta4@contoh.test'],
            'kuota_ditolak' => ['Eka Lestari', 'peserta5@contoh.test'],
            'belum_aktif' => ['Farhan Akbar', 'peserta6@contoh.test'],
            'aktif' => ['Gita Permata', 'peserta7@contoh.test'],
            'refund_rekening' => ['Hadi Wijaya', 'peserta8@contoh.test'],
            'refund_diproses' => ['Intan Sari', 'peserta9@contoh.test'],
            'refund_selesai' => ['Joko Santoso', 'peserta10@contoh.test'],
        ];

        foreach ($akun as $key => [$name, $email]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('Uji12345!'),
                    'is_active' => true,
                    'email_verified_at' => $this->now,
                    'privacy_consented_at' => $this->now,
                ],
            );
            $role = match ($key) {
                'super_admin' => 'super_admin',
                'admin_silau' => 'admin_silau',
                'admin_keuangan' => 'admin_keuangan',
                'admin_track' => 'admin_track',
                default => 'peserta',
            };
            $user->syncRoles([$role]);
            $this->users[$key] = $user;
        }
    }

    private function seedMaster(): void
    {
        foreach (DB::table('peminatans')->orderBy('id')->get() as $peminatan) {
            $this->peminatans[$peminatan->kode] = $peminatan;

            $formulir = $this->pastikanTarif($peminatan, 'formulir', null, 300000);
            $this->tarifs[$peminatan->kode.':formulir'] = $formulir;

            for ($semester = 1; $semester <= (int) $peminatan->durasi_semester; $semester++) {
                $tarif = $this->pastikanTarif($peminatan, 'semester', $semester, $peminatan->kode === 'ADB' ? 5500000 : 6500000);
                $this->tarifs[$peminatan->kode.':semester:'.$semester] = $tarif;
            }
        }

        $this->rekening['formulir'] = $this->pastikanRekening('formulir', 'Bank Demo Nusantara', '000000000001');
        $this->rekening['semester'] = $this->pastikanRekening('semester', 'Bank Demo Indonesia', '000000000002');
    }

    private function seedPeriode(): void
    {
        $dibuka = $this->baris('periode_pendaftarans', ['nama' => 'Periode Dummy Dibuka'], [
            'tanggal_mulai' => $this->now->copy()->subDays(30),
            'tanggal_selesai' => $this->now->copy()->addDays(30),
            'status' => 'dibuka',
            'ditutup_pada' => null,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
        $ditutup = $this->baris('periode_pendaftarans', ['nama' => 'Periode Dummy Ditutup'], [
            'tanggal_mulai' => $this->now->copy()->subYear()->subMonths(3),
            'tanggal_selesai' => $this->now->copy()->subYear()->subMonths(2),
            'status' => 'ditutup',
            'ditutup_pada' => $this->now->copy()->subYear()->subMonths(2),
            'created_at' => $this->now->copy()->subYear(),
            'updated_at' => $this->now->copy()->subYear(),
        ]);

        foreach ($this->peminatans as $peminatan) {
            $this->baris('peminatan_periodes', [
                'periode_pendaftaran_id' => $dibuka->id,
                'peminatan_id' => $peminatan->id,
            ], [
                'kuota_min' => 10,
                'status' => 'berjalan',
                'dasar_pembatalan' => null,
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
            $this->baris('peminatan_periodes', [
                'periode_pendaftaran_id' => $ditutup->id,
                'peminatan_id' => $peminatan->id,
            ], [
                'kuota_min' => 10,
                'status' => 'berjalan',
                'dasar_pembatalan' => null,
                'alasan_pembatalan' => null,
                'dibatalkan_oleh' => null,
                'dibatalkan_pada' => null,
                'created_at' => $this->now->copy()->subYear(),
                'updated_at' => $this->now->copy()->subYear(),
            ]);
        }

        $this->baris('periode_akademiks', ['nama' => 'Semester Dummy Ganjil 2026/2027'], [
            'tanggal_mulai' => $this->now->copy()->addMonths(2)->toDateString(),
            'tanggal_selesai' => $this->now->copy()->addMonths(7)->toDateString(),
            'rollover_dijalankan_pada' => null,
            'rollover_dijalankan_oleh' => null,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);

        $this->baris('periode_akademiks', ['nama' => 'Semester Dummy Genap 2026/2027'], [
            'tanggal_mulai' => $this->now->copy()->addMonths(8)->toDateString(),
            'tanggal_selesai' => $this->now->copy()->addMonths(13)->toDateString(),
            'rollover_dijalankan_pada' => null,
            'rollover_dijalankan_oleh' => null,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);

        $this->periodePendaftaranDibuka = (int) $dibuka->id;
        $this->periodeAkademik = (int) DB::table('periode_akademiks')
            ->where('nama', 'Semester Dummy Ganjil 2026/2027')->value('id');
    }

    private int $periodePendaftaranDibuka;

    private int $periodeAkademik;

    private function seedPendaftaranDanDokumen(): void
    {
        /** @var array<string, array{string, string|null, string}> $kasus */
        $kasus = [
            'draft' => ['draf', null, 'Alya Putri'],
            'diajukan' => ['diajukan', 'menunggu_verifikasi', 'Bima Saputra'],
            'revisi' => ['perlu_revisi', 'revisi', 'Citra Maharani'],
            'kuota_menunggu' => ['masuk_kuota', 'valid', 'Deni Pratama'],
            'kuota_ditolak' => ['masuk_kuota', 'valid', 'Eka Lestari'],
            'belum_aktif' => ['npd_terbit', 'valid', 'Farhan Akbar'],
            'aktif' => ['npd_terbit', 'valid', 'Gita Permata'],
            'refund_rekening' => ['dibatalkan', 'valid', 'Hadi Wijaya'],
            'refund_diproses' => ['dibatalkan', 'valid', 'Intan Sari'],
            'refund_selesai' => ['dibatalkan', 'valid', 'Joko Santoso'],
        ];

        $index = 1;
        foreach ($kasus as $key => [$status, $statusDokumen, $name]) {
            $user = $this->users[$key];
            $tanggal = $this->now->copy()->subDays($index * 2);
            $nomor = sprintf('PV-%s-%06d', $this->now->format('Y'), 900000 + $index);
            $isDraft = $status === 'draf';
            $nik = $isDraft ? null : sprintf('2171000000%06d', $index);
            $peminatanPeriode = (int) DB::table('peminatan_periodes')
                ->where('periode_pendaftaran_id', $this->periodePendaftaranDibuka)
                ->where('peminatan_id', $this->peminatans['TRPL']->id)
                ->value('id');

            $pendaftaran = $this->baris('pendaftarans', ['nomor_pendaftaran' => $nomor], [
                'user_id' => $user->id,
                'peminatan_periode_id' => $peminatanPeriode,
                'status' => $status,
                'nama_lengkap' => $isDraft ? null : $name,
                'nik_terenkripsi' => $nik === null ? null : encrypt($nik),
                'nik_hash' => $nik === null ? null : app(NikHasher::class)->hash($nik),
                'tempat_lahir' => $isDraft ? null : 'Batam',
                'tanggal_lahir' => $isDraft ? null : $this->now->copy()->subYears(20 + ($index % 5))->toDateString(),
                'jenis_kelamin' => $isDraft ? null : ($index % 2 === 0 ? 'P' : 'L'),
                'no_hp' => $isDraft ? null : sprintf('08120000%04d', $index),
                'alamat' => $isDraft ? null : sprintf('Alamat Contoh %d, Batam', $index),
                'asal_sekolah' => $isDraft ? null : 'SMK Negeri Contoh Batam',
                'tahun_lulus' => $isDraft ? null : (int) $this->now->format('Y') - 2,
                'waktu_pengajuan' => in_array($status, ['diajukan', 'perlu_revisi', 'masuk_kuota', 'npd_terbit', 'dibatalkan'], true) ? $tanggal : null,
                'waktu_masuk_kuota' => in_array($status, ['masuk_kuota', 'npd_terbit', 'dibatalkan'], true) ? $tanggal->copy()->addDay() : null,
                'durasi_semester_snapshot' => $isDraft ? null : $this->peminatans['TRPL']->durasi_semester,
                'alasan_batal' => $status === 'dibatalkan' ? 'Data contoh untuk pengujian pembatalan peminatan.' : null,
                'created_at' => $tanggal,
                'updated_at' => $tanggal,
            ]);
            $this->pendaftarans[$key] = (int) $pendaftaran->id;
            $this->seedDokumen((int) $pendaftaran->id, $nomor, $key, $statusDokumen, $tanggal);
            $index++;
        }
    }

    private function seedDokumen(int $pendaftaranId, string $nomor, string $key, ?string $statusDokumen, Carbon $tanggal): void
    {
        $jenisDokumen = ['ktp', 'ijazah_skl_rapor', 'skhu_nilai'];

        foreach ($jenisDokumen as $jenis) {
            $keputusan = match (true) {
                $statusDokumen === null => null,
                $statusDokumen === 'revisi' && $jenis === 'ktp' => 'ditolak',
                $statusDokumen === 'menunggu_verifikasi' => null,
                default => 'valid',
            };
            $dokumenStatus = match ($keputusan) {
                'ditolak' => 'ditolak',
                'valid' => 'valid',
                default => 'menunggu_verifikasi',
            };
            $dokumen = $this->baris('dokumens', [
                'pendaftaran_id' => $pendaftaranId,
                'jenis' => $jenis,
            ], [
                'wajib' => true,
                'status' => $dokumenStatus,
                'versi_aktif_id' => null,
                'created_at' => $tanggal,
                'updated_at' => $tanggal,
            ]);

            if ($statusDokumen === null) {
                continue;
            }

            $path = sprintf('dummy/pendaftaran/%s/%s.pdf', $nomor, $jenis);
            $bytes = $this->pdf('Dokumen contoh '.$jenis.' - '.$nomor);
            Storage::disk('private')->put($path, $bytes);
            $versiId = $this->baris('dokumen_versis', [
                'dokumen_id' => $dokumen->id,
                'path' => $path,
            ], [
                'nama_asli' => $jenis.'-contoh.pdf',
                'mime' => 'application/pdf',
                'ukuran' => strlen($bytes),
                'sha256' => hash('sha256', $bytes),
                'diunggah_pada' => $tanggal,
                'created_at' => $tanggal,
                'updated_at' => $tanggal,
            ]);
            DB::table('dokumens')->where('id', $dokumen->id)->update([
                'versi_aktif_id' => $versiId->id,
                'updated_at' => $tanggal,
            ]);

            if ($keputusan !== null) {
                $kriteria = DB::table('kriteria_checklists')->where('jenis_dokumen', $jenis)->where('is_active', true)->orderBy('urutan')->get();
                $checklist = $kriteria->map(fn (object $item, int $i): array => [
                    'kriteria_id' => (int) $item->id,
                    'terpenuhi' => $keputusan === 'valid' || $i !== 0,
                ])->all();

                $this->baris('verifikasi_dokumens', [
                    'dokumen_versi_id' => $versiId->id,
                    'keputusan' => $keputusan,
                ], [
                    'hasil_checklist' => json_encode($checklist, JSON_THROW_ON_ERROR),
                    'alasan' => $keputusan === 'ditolak' ? 'Foto contoh kurang jelas; silakan unggah ulang.' : null,
                    'diverifikasi_oleh' => $this->users['admin_silau']->id,
                    'kanal' => 'web',
                    'created_at' => $tanggal->copy()->addHour(),
                    'updated_at' => $tanggal->copy()->addHour(),
                ]);
            }
        }
    }

    private function seedPesertaDidik(): void
    {
        foreach ([
            'belum_aktif' => ['MC-TRPL-2026-9001', 1, 'belum_aktif'],
            'aktif' => ['MC-TRPL-2026-9002', 2, 'aktif'],
        ] as $key => [$npd, $semester, $status]) {
            $id = $this->baris('peserta_didiks', ['pendaftaran_id' => $this->pendaftarans[$key]], [
                'user_id' => $this->users[$key]->id,
                'npd' => $npd,
                'semester_berjalan' => $semester,
                'durasi_semester' => (int) $this->peminatans['TRPL']->durasi_semester,
                'status' => $status,
                'npd_terbit_pada' => $this->now->copy()->subDays(5),
                'created_at' => $this->now->copy()->subDays(5),
                'updated_at' => $this->now->copy()->subDays(5),
            ]);
            $this->pesertaDidiks[$key] = (int) $id->id;
        }
    }

    private function seedTagihanDanBukti(): void
    {
        /** @var list<array{key: string, jenis: string, semester: int|null, peserta: string|null, periode: int|null, status: string, bukti: string|null}> $baris */
        $baris = [
            ['key' => 'diajukan', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'belum_bayar', 'bukti' => null],
            ['key' => 'revisi', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'belum_bayar', 'bukti' => null],
            ['key' => 'kuota_menunggu', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'menunggu_verifikasi', 'bukti' => 'menunggu'],
            ['key' => 'kuota_ditolak', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'ditolak', 'bukti' => 'ditolak'],
            ['key' => 'belum_aktif', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'lunas', 'bukti' => 'diterima'],
            ['key' => 'belum_aktif', 'jenis' => 'semester', 'semester' => 1, 'peserta' => 'belum_aktif', 'periode' => $this->periodeAkademik, 'status' => 'belum_bayar', 'bukti' => null],
            ['key' => 'aktif', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'lunas', 'bukti' => 'diterima'],
            ['key' => 'aktif', 'jenis' => 'semester', 'semester' => 1, 'peserta' => 'aktif', 'periode' => $this->periodeAkademik, 'status' => 'lunas', 'bukti' => 'diterima'],
            ['key' => 'aktif', 'jenis' => 'semester', 'semester' => 2, 'peserta' => 'aktif', 'periode' => $this->periodeAkademik, 'status' => 'menunggu_verifikasi', 'bukti' => 'menunggu'],
            ['key' => 'refund_rekening', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'lunas', 'bukti' => 'diterima'],
            ['key' => 'refund_diproses', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'lunas', 'bukti' => 'diterima'],
            ['key' => 'refund_selesai', 'jenis' => 'formulir', 'semester' => null, 'peserta' => null, 'periode' => null, 'status' => 'lunas', 'bukti' => 'diterima'],
        ];

        foreach ($baris as $index => $item) {
            $key = $item['key'];
            $jenis = $item['jenis'];
            $semester = $item['semester'];
            $pesertaKey = $item['peserta'];
            $periodeAkademik = $item['periode'];
            $status = $item['status'];
            $statusBukti = $item['bukti'];
            $referensi = sprintf('TG-%s-%06d', $this->now->format('Y'), 990001 + $index);
            $tarif = $jenis === 'formulir'
                ? $this->tarifs['TRPL:formulir']
                : $this->tarifs['TRPL:semester:'.$semester];
            $nominal = (int) $tarif->nominal;
            $kodeUnik = 201 + $index;
            $rekeningId = $this->rekening[$jenis];
            $rekening = DB::table('rekening_institusis')->where('id', $rekeningId)->first();
            $tanggal = $this->now->copy()->subDays(10 - $index);

            $tagihan = $this->baris('tagihans', ['kode_referensi' => $referensi], [
                'user_id' => $this->users[$key]->id,
                'pendaftaran_id' => $this->pendaftarans[$key],
                'peserta_didik_id' => $pesertaKey === null ? null : $this->pesertaDidiks[$pesertaKey],
                'periode_akademik_id' => $periodeAkademik,
                'tarif_id' => $tarif->id,
                'rekening_institusi_id' => $rekeningId,
                'rekening_bank' => $rekening->nama_bank,
                'rekening_nomor' => $rekening->nomor_rekening,
                'rekening_atas_nama' => $rekening->atas_nama,
                'jenis' => $jenis,
                'semester_ke' => $semester,
                'nominal_dasar' => $nominal,
                'kode_unik' => $kodeUnik,
                'nominal_total' => $nominal + $kodeUnik,
                'jatuh_tempo' => $this->now->copy()->addDays(7)->toDateString(),
                'jatuh_tempo_manual' => false,
                'status' => $status,
                'lunas_pada' => $status === 'lunas' ? $tanggal : null,
                'created_at' => $tanggal,
                'updated_at' => $tanggal,
            ]);
            if ($statusBukti !== null) {
                $this->seedBukti((int) $tagihan->id, $referensi, $statusBukti, $nominal + $kodeUnik, $tanggal);
            }
        }
    }

    private function seedBukti(int $tagihanId, string $referensi, string $keputusan, int $nominal, Carbon $tanggal): void
    {
        $path = 'dummy/bukti/'.$referensi.'.pdf';
        $bytes = $this->pdf('Bukti pembayaran contoh '.$referensi);
        Storage::disk('private')->put($path, $bytes);
        $checksum = hash('sha256', $bytes);
        $bukti = $this->baris('bukti_pembayarans', ['tagihan_id' => $tagihanId], [
            'path' => $path,
            'mime' => 'application/pdf',
            'ukuran' => strlen($bytes),
            'sha256' => $checksum,
            'diunggah_pada' => $tanggal,
            'tanggal_transfer' => $tanggal->toDateString(),
            'nominal_transfer' => $nominal,
            'bank_pengirim' => 'Bank Contoh',
            'nama_pengirim' => 'Pengguna Dummy',
            'keputusan' => $keputusan,
            'alasan' => $keputusan === 'ditolak' ? 'Nominal contoh tidak sesuai dengan tagihan.' : null,
            'diverifikasi_oleh' => $keputusan === 'menunggu' ? null : $this->users['admin_keuangan']->id,
            'diverifikasi_pada' => $keputusan === 'menunggu' ? null : $tanggal->copy()->addHour(),
            'kanal' => 'web',
            'created_at' => $tanggal,
            'updated_at' => $tanggal,
        ]);

        if ($bukti->sha256 !== $checksum && $bukti->path === $path) {
            DB::table('bukti_pembayarans')->where('id', $bukti->id)->update(['sha256' => $checksum]);
        }
    }

    private function seedRefund(): void
    {
        $indeksTagihan = [
            'refund_rekening' => 9,
            'refund_diproses' => 10,
            'refund_selesai' => 11,
        ];
        $status = [
            'refund_rekening' => 'menunggu_data_rekening',
            'refund_diproses' => 'diproses',
            'refund_selesai' => 'selesai',
        ];

        foreach ($indeksTagihan as $key => $index) {
            $tagihan = DB::table('tagihans')->where('kode_referensi', sprintf('TG-%s-%06d', $this->now->format('Y'), 990001 + $index))->first();
            if (! $tagihan) {
                continue;
            }

            $selesai = $key === 'refund_selesai';
            $path = $selesai ? 'dummy/refund/RF-DUMMY-'.$key.'.pdf' : null;
            if ($path !== null) {
                Storage::disk('private')->put($path, $this->pdf('Bukti transfer contoh refund'));
            }

            $refund = $this->baris('refunds', ['pendaftaran_id' => $this->pendaftarans[$key]], [
                'user_id' => $this->users[$key]->id,
                'sebab' => 'peminatan_dibatalkan',
                'nominal' => $tagihan->nominal_dasar,
                'nama_bank' => $key === 'refund_rekening' ? null : 'Bank Demo',
                'no_rekening_terenkripsi' => $key === 'refund_rekening' ? null : encrypt('0000000000'.(string) ($index + 1)),
                'nama_pemilik_rekening' => $key === 'refund_rekening' ? null : $this->users[$key]->name,
                'status' => $status[$key],
                'alasan_ditolak' => null,
                'bukti_transfer_path' => $path,
                'diproses_oleh' => $key === 'refund_rekening' ? null : $this->users['admin_keuangan']->id,
                'selesai_pada' => $selesai ? $this->now->copy()->subDay() : null,
                'created_at' => $this->now->copy()->subDays(3),
                'updated_at' => $this->now->copy()->subDays(3),
            ]);

            $this->baris('refund_items', ['tagihan_id' => $tagihan->id], [
                'refund_id' => $refund->id,
                'nominal_dasar' => $tagihan->nominal_dasar,
                'disertakan' => true,
                'alasan_dikecualikan' => null,
                'dicocokkan_oleh' => $key === 'refund_rekening' ? null : $this->users['admin_keuangan']->id,
                'created_at' => $this->now->copy()->subDays(3),
                'updated_at' => $this->now->copy()->subDays(3),
            ]);
        }
    }

    private function seedArsip(): void
    {
        $periodeId = (int) DB::table('periode_pendaftarans')->where('nama', 'Periode Dummy Ditutup')->value('id');
        $this->baris('arsip_periodes', ['periode_pendaftaran_id' => $periodeId], [
            'status' => 'gagal',
            'path' => null,
            'nama_file' => null,
            'format' => 'xlsx',
            'jumlah_baris' => null,
            'ringkasan' => json_encode(['pesan' => 'Arsip dummy gagal dibuat untuk menampilkan state gagal.'], JSON_THROW_ON_ERROR),
            'ukuran_byte' => null,
            'sha256' => null,
            'percobaan' => 3,
            'galat_terakhir' => 'Contoh kegagalan arsip untuk pengujian lokal.',
            'dibuat_pada' => null,
            'diperiksa_pada' => null,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
    }

    private function seedCms(): void
    {
        foreach ([
            ['jadwal', 'Jadwal pendaftaran contoh', 'Periode pendaftaran dibuka hingga akhir bulan.'],
            ['pengumuman', 'Pendaftaran program dibuka', 'Data ini hanya contoh untuk pengembangan lokal.'],
            ['alur', 'Alur pendaftaran', 'Lengkapi formulir, unggah dokumen, tunggu verifikasi, lalu selesaikan pembayaran.'],
            ['kontak', 'Kontak layanan', 'Hubungi layanan administrasi Polibatam melalui kanal resmi.'],
            ['faq', 'Pertanyaan yang sering diajukan', 'Hubungi admin bila membutuhkan bantuan pendaftaran.'],
        ] as [$bagian, $judul, $isi]) {
            $this->baris('konten_cms', ['bagian' => $bagian, 'judul' => $judul], [
                'isi' => $isi,
                'status' => 'terbit',
                'diterbitkan_pada' => $this->now,
                'diubah_oleh' => $this->users['super_admin']->id,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }
    }

    private function seedNotifikasi(): void
    {
        foreach ([
            ['diajukan', 'Pendaftaran diterima', 'Formulir contoh Anda sedang menunggu verifikasi.'],
            ['kuota_menunggu', 'Pembayaran menunggu verifikasi', 'Bukti pembayaran contoh sudah diterima.'],
            ['aktif', 'Tagihan semester tersedia', 'Silakan periksa tagihan semester contoh Anda.'],
        ] as [$key, $judul, $isi]) {
            $user = $this->users[$key];
            $exists = DB::table('notifications')
                ->where('notifiable_type', $user->getMorphClass())
                ->where('notifiable_id', $user->id)
                ->where('type', Pemberitahuan::class)
                ->where('data->jenis', 'data_dummy')
                ->where('data->judul', $judul)
                ->exists();
            if ($exists) {
                continue;
            }

            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => Pemberitahuan::class,
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->id,
                'data' => json_encode([
                    'jenis' => 'data_dummy',
                    'judul' => $judul,
                    'isi' => $isi,
                    'url' => rtrim((string) config('app.url'), '/').($user->adalahAdmin() ? '/admin' : '/dasbor'),
                ], JSON_THROW_ON_ERROR),
                'read_at' => null,
                'created_at' => $this->now->copy()->subHour(),
                'updated_at' => $this->now->copy()->subHour(),
            ]);
        }
    }

    private function seedAudit(): void
    {
        if (DB::table('audit_logs')->where('aksi', 'seed_data_dummy')->exists()) {
            return;
        }

        app(AuditLogger::class)->catat(
            aksi: 'seed_data_dummy',
            entitasType: 'DummyDataSeeder',
            hasil: 'berhasil',
            sesudah: ['dataset' => 'local'],
            kanal: 'sistem',
            pelaku: $this->users['super_admin'],
        );
    }

    private function pastikanTarif(object $peminatan, string $jenis, ?int $semester, int $nominal): object
    {
        return $this->baris('tarifs', [
            'peminatan_id' => $peminatan->id,
            'jenis' => $jenis,
            'semester_ke' => $semester,
            'tanggal_efektif' => '2026-01-01',
        ], [
            'nominal' => $nominal,
            'dibuat_oleh' => $this->users['admin_track']->id,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
    }

    private function pastikanRekening(string $jenis, string $bank, string $nomor): int
    {
        $aktif = DB::table('rekening_institusis')->where('jenis_tagihan', $jenis)->where('status', 'aktif')->first();
        if ($aktif) {
            return (int) $aktif->id;
        }

        $rekening = $this->baris('rekening_institusis', [
            'jenis_tagihan' => $jenis,
            'nomor_rekening' => $nomor,
        ], [
            'nama_bank' => $bank,
            'atas_nama' => 'Politeknik Negeri Batam (Data Dummy)',
            'status' => 'aktif',
            'dibuat_oleh' => $this->users['admin_keuangan']->id,
            'diubah_oleh' => null,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);

        return (int) $rekening->id;
    }

    /**
     * Cari baris berdasarkan kunci bisnis, lalu buat hanya jika belum tersedia.
     *
     * @param  array<string, mixed>  $kunci
     * @param  array<string, mixed>  $nilai
     */
    private function baris(string $tabel, array $kunci, array $nilai): object
    {
        $query = DB::table($tabel);
        foreach ($kunci as $kolom => $nilaiKunci) {
            $nilaiKunci === null
                ? $query->whereNull($kolom)
                : $query->where($kolom, $nilaiKunci);
        }

        $ada = $query->first();
        if ($ada) {
            return $ada;
        }

        $id = DB::table($tabel)->insertGetId(array_merge($kunci, $nilai));

        return (object) array_merge(['id' => $id], $kunci, $nilai);
    }

    private function pdf(string $judul): string
    {
        $judul = preg_replace('/[^A-Za-z0-9 -]/', '', Str::ascii($judul)) ?: 'Dokumen Dummy';
        $stream = 'BT /F1 14 Tf 50 740 Td ('.$judul.') Tj ET';
        $objek = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offset = [0];
        foreach ($objek as $index => $isi) {
            $offset[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$isi."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offset, 1) as $pos) {
            $pdf .= sprintf("%010d 00000 n \n", $pos);
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }
}
