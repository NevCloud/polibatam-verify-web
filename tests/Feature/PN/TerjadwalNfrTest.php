<?php

use App\Actions\Pendaftaran\AnonimkanRetensi;
use App\Jobs\JalankanUlangPerintah;
use App\Models\AuditLog;
use App\Notifications\AlertJadwalGagal;
use App\Services\PemantauJadwal;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Notification::fake();
    Queue::fake();
    config(['services.alert_teknis.email' => 'tim-teknis@polibatam.test']);
});

it('NFR-25: gagal ke-1 dan ke-2 dicoba ulang otomatis; gagal ke-3 mengirim alert sekali tanpa percobaan ulang', function () {
    $pemantau = app(PemantauJadwal::class);

    expect($pemantau->gagal('periode:tutup'))->toBe(1);
    expect($pemantau->gagal('periode:tutup'))->toBe(2);
    Notification::assertNothingSent();
    Queue::assertPushed(JalankanUlangPerintah::class, 2);

    expect($pemantau->gagal('periode:tutup'))->toBe(3);
    expect($pemantau->gagal('periode:tutup'))->toBe(4);
    Queue::assertPushed(JalankanUlangPerintah::class, 2);
    Notification::assertSentOnDemandTimes(AlertJadwalGagal::class, 1);
    Notification::assertSentOnDemand(AlertJadwalGagal::class,
        fn ($n, $channels, $notifiable) => $n->perintah === 'periode:tutup' && $notifiable->routes['mail'] === 'tim-teknis@polibatam.test');
});

it('NFR-25: hitungan berturut-turut direset saat berhasil dan terpisah per perintah', function () {
    $pemantau = app(PemantauJadwal::class);
    $pemantau->gagal('ekspor:bersihkan');
    $pemantau->gagal('ekspor:bersihkan');
    $pemantau->gagal('periode:buka');
    $pemantau->berhasil('ekspor:bersihkan');

    expect($pemantau->jumlahGagal('ekspor:bersihkan'))->toBe(0)
        ->and($pemantau->jumlahGagal('periode:buka'))->toBe(1)
        ->and($pemantau->gagal('ekspor:bersihkan'))->toBe(1);
    Notification::assertNothingSent();
});

it('NFR-25: percobaan ulang menjalankan perintah; berhasil mereset hitungan, gagal menambahnya', function () {
    $pemantau = app(PemantauJadwal::class);
    $pemantau->gagal('list');
    (new JalankanUlangPerintah('list'))->handle($pemantau);
    expect($pemantau->jumlahGagal('list'))->toBe(0);

    (new JalankanUlangPerintah('perintah:tidak-ada'))->handle($pemantau);
    expect($pemantau->jumlahGagal('perintah:tidak-ada'))->toBe(1);
});

it('NFR-25: tanpa alamat tim teknis, alert tetap tercatat di log tanpa galat', function () {
    config(['services.alert_teknis.email' => null]);
    $pemantau = app(PemantauJadwal::class);
    foreach (range(1, 3) as $_) {
        $pemantau->gagal('rollover:peringatan');
    }
    Notification::assertNothingSent();
});

it('NFR-25: semua proses terjadwal NFR-25 dipasangi pemantau (callback sukses & gagal)', function () {
    $dipantau = collect(app(Schedule::class)->events())
        ->filter(fn ($e) => (new ReflectionProperty($e, 'afterCallbacks'))->getValue($e) !== [])
        ->map(fn ($e) => trim(str($e->command)->after('artisan')->replace(["'", '"'], '')))
        ->values()->all();

    expect($dipantau)->toContain('pendaftaran:batalkan-kedaluwarsa', 'periode:tutup', 'periode:buka', 'rollover:peringatan',
        'ekspor:bersihkan', 'arsip:periksa-integritas', 'tagihan:kirim-pengingat', 'tagihan:cek-tanpa-jatuh-tempo', 'retensi:anonimkan');
});

it('NFR-13: Dibatalkan > 5 tahun dianonimkan (data pribadi, berkas, rekening refund final); yang lain utuh; idempoten', function () {
    $this->seed();
    Storage::fake('private');
    $pp = bukaPeriode();

    $lama = drafLengkap(buatPengguna('peserta'), $pp);
    $baru = drafLengkap(buatPengguna('peserta'), $pp);
    $aktifLama = drafLengkap(buatPengguna('peserta'), $pp);
    Storage::disk('private')->put("pendaftaran/{$lama->id}/ktp.pdf", '%PDF');
    Storage::disk('private')->put("pendaftaran/{$baru->id}/ktp.pdf", '%PDF');

    $enamTahun = now()->subYears(AnonimkanRetensi::TAHUN_RETENSI + 1);
    DB::table('pendaftarans')->where('id', $lama->id)->update(['status' => 'dibatalkan', 'updated_at' => $enamTahun]);
    DB::table('pendaftarans')->where('id', $baru->id)->update(['status' => 'dibatalkan', 'updated_at' => now()->subYears(4)]);
    DB::table('pendaftarans')->where('id', $aktifLama->id)->update(['updated_at' => $enamTahun]);
    DB::table('refunds')->insert([
        'pendaftaran_id' => $lama->id, 'user_id' => $lama->user_id, 'sebab' => 'peminatan_dibatalkan', 'nominal' => 300000,
        'nama_bank' => 'BNI', 'no_rekening_terenkripsi' => encrypt('0123456789'), 'nama_pemilik_rekening' => 'Pemilik',
        'status' => 'selesai', 'bukti_transfer_path' => 'refund/bukti.pdf', 'created_at' => $enamTahun, 'updated_at' => $enamTahun,
    ]);

    $this->artisan('retensi:anonimkan')->expectsOutput('1 pendaftaran dianonimkan.')->assertSuccessful();
    $this->artisan('retensi:anonimkan')->expectsOutput('0 pendaftaran dianonimkan.')->assertSuccessful();

    $row = DB::table('pendaftarans')->find($lama->id);
    expect($row->nama_lengkap)->toBe(AnonimkanRetensi::PENANDA)
        ->and($row->nik_terenkripsi)->toBeNull()->and($row->nik_hash)->toBeNull()
        ->and($row->alamat)->toBeNull()->and($row->no_hp)->toBeNull()
        ->and($row->nomor_pendaftaran)->toBe($lama->nomor_pendaftaran)
        ->and(DB::table('refunds')->where('pendaftaran_id', $lama->id)->value('no_rekening_terenkripsi'))->toBeNull()
        ->and(DB::table('pendaftarans')->find($baru->id)->nik_hash)->not->toBeNull()
        ->and(DB::table('pendaftarans')->find($aktifLama->id)->nik_hash)->not->toBeNull()
        ->and(AuditLog::where('aksi', 'anonimkan_retensi')->where('entitas_id', $lama->id)->count())->toBe(1);
    Storage::disk('private')->assertMissing("pendaftaran/{$lama->id}/ktp.pdf");
    Storage::disk('private')->assertExists("pendaftaran/{$baru->id}/ktp.pdf");
});
