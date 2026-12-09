<?php

use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\Tagihan;
use App\Notifications\Pemberitahuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
 * PN N-1 (UAS-02, 03, 10, 11, 12): kasus uji TST-43–TST-67 Keamanan Basis Data §14–§15.
 * TST-48 (akun DB) ada di P00/SkemaTest; TST-51 (Lunas lewat API, ALLOW) di P06/VerifikasiApiTest.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('private');
    Notification::fake();
    $this->pp = bukaPeriode();
    rekeningAktif('formulir');
});

it('TST-43–47 (UAS-02): login dua tahap, password & TOTP salah ditolak umum + audit, /me tanpa token 401', function () {
    $admin = buatPengguna('admin_silau');
    $rahasia = pasang2fa($admin);

    $tantangan = $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'password', 'nama_perangkat' => 'Uji'])
        ->assertOk()->assertJsonMissingPath('data.token')->json('data.challenge_token'); // TST-43
    expect($tantangan)->toBeString();

    $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'salah', 'nama_perangkat' => 'Uji'])
        ->assertStatus(422)->assertJsonPath('errors.email.0', 'Email atau password salah'); // TST-45

    $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => $tantangan, 'code' => '000000'])
        ->assertStatus(422)->assertJsonMissingPath('data.token'); // TST-46
    expect(AuditLog::where('user_id', $admin->id)->where('hasil', 'gagal')->exists())->toBeTrue();

    $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => $tantangan, 'code' => kodeTotp($rahasia)])
        ->assertOk()->assertJsonStructure(['data' => ['token']]); // TST-44

    app('auth')->forgetGuards();
    $this->getJson('/api/v1/me')->assertUnauthorized(); // TST-47
});

it('TST-49, 50, 52, 53 (UAS-03): otorisasi per role web & API', function () {
    $silau = masukApi(buatPengguna('admin_silau'));
    $this->getJson('/api/v1/verifikasi-berkas', bearer($silau))->assertOk(); // TST-49
    $this->getJson('/api/v1/verifikasi-pembayaran', bearer($silau))->assertForbidden(); // TST-50

    $peserta = buatPengguna('peserta');
    $this->postJson('/api/v1/auth/login', ['email' => $peserta->email, 'password' => 'password', 'nama_perangkat' => 'Uji'])
        ->assertForbidden(); // TST-52

    $track = buatPengguna('admin_track');
    pasang2fa($track);
    $this->actingAs($track)->get(route('admin.audit-log.index'))->assertForbidden(); // TST-53
});

it('TST-54–59 (UAS-10): token valid, diubah, dicabut logout, dicabut admin, kedaluwarsa; tersimpan sebagai hash', function () {
    $admin = buatPengguna('admin_keuangan');
    $token = masukApi($admin);
    $this->getJson('/api/v1/me', bearer($token))->assertOk(); // TST-54
    $this->getJson('/api/v1/me', bearer(substr($token, 0, -1).(str_ends_with($token, 'a') ? 'b' : 'a')))->assertUnauthorized(); // TST-55

    $baris = DB::table('personal_access_tokens')->where('tokenable_id', $admin->id)->first();
    expect($baris->token)->toMatch('/^[0-9a-f]{64}$/')->and($token)->not->toContain($baris->token); // TST-59

    $this->postJson('/api/v1/auth/logout', [], bearer($token))->assertNoContent();
    $this->getJson('/api/v1/me', bearer($token))->assertUnauthorized(); // TST-56

    $kedua = $admin->createToken('Perangkat 2', ['*'], now()->addHours(12))->plainTextToken; // kode TOTP yang sama tidak boleh dipakai ulang
    DB::table('personal_access_tokens')->where('tokenable_id', $admin->id)->update(['expires_at' => now()->subMinute()]);
    $this->getJson('/api/v1/me', bearer($kedua))->assertUnauthorized(); // TST-58

    $ketiga = $admin->createToken('Perangkat 3', ['*'], now()->addHours(12))->plainTextToken;
    $sa = buatPengguna('super_admin');
    pasang2fa($sa);
    $this->actingAs($sa)->put(route('admin.akun.status', $admin), ['is_active' => 0, 'alasan' => 'Pindah tugas (uji TST-57)']);
    $this->getJson('/api/v1/me', bearer($ketiga))->assertUnauthorized(); // TST-57
});

it('TST-60–65 (UAS-11): kepemilikan tagihan, dokumen, notifikasi; Keuangan tidak berhak atas dokumen pendaftar', function () {
    $a = pendaftaranBertagihan($this->pp, false);
    $b = pendaftaranBertagihan($this->pp, false);
    $tagihanA = Tagihan::where('pendaftaran_id', $a->id)->firstOrFail();
    $tagihanB = Tagihan::where('pendaftaran_id', $b->id)->firstOrFail();

    $this->actingAs($a->user)->get(route('tagihan.show', $tagihanB))->assertForbidden(); // TST-60
    $this->actingAs($a->user)->get(route('tagihan.show', $tagihanA))->assertOk(); // TST-61

    $ktpB = Dokumen::where('pendaftaran_id', $b->id)->where('jenis', 'ktp')->value('versi_aktif_id');
    $this->actingAs($a->user)->get(route('pendaftaran.berkas.lihat', [$b, $ktpB]))->assertForbidden(); // TST-62

    $notif = fn (string $judul) => ['id' => (string) Str::uuid(), 'type' => Pemberitahuan::class, 'data' => ['jenis' => 'uji', 'judul' => $judul, 'isi' => 'Isi', 'url' => null]];
    $silauA = buatPengguna('admin_silau');
    $silauB = buatPengguna('admin_silau');
    $milikA = $silauA->notifications()->create($notif('A'))->id;
    $milikB = $silauB->notifications()->create($notif('B'))->id;
    $token = masukApi($silauA);
    $this->patchJson("/api/v1/notifikasi/{$milikB}/dibaca", [], bearer($token))->assertNotFound(); // TST-63
    $this->patchJson("/api/v1/notifikasi/{$milikA}/dibaca", [], bearer($token))->assertOk(); // TST-64

    $keuangan = masukApi(buatPengguna('admin_keuangan'));
    $this->getJson("/api/v1/berkas/{$ktpB}/tautan", bearer($keuangan))->assertStatus(404); // TST-65: id ditafsirkan sebagai bukti bayar (A-91) → tidak ada
});

it('TST-66/67 (UAS-12): payload injeksi pada cari & urut diperlakukan sebagai teks / di-whitelist, tanpa galat SQL dan tanpa penundaan', function (string $q, string $urut) {
    pendaftaranBertagihan($this->pp, false);
    $silau = buatPengguna('admin_silau');
    pasang2fa($silau);

    $mulai = microtime(true);
    $this->actingAs($silau)->get(route('admin.data-pendaftaran.index', ['q' => $q, 'urut' => $urut]))
        ->assertOk()->assertDontSee('@example', false); // payload hanya tampil kembali ter-escape di kotak cari
    expect(microtime(true) - $mulai)->toBeLessThan(2.5);

    $token = masukApi(buatPengguna('admin_silau'));
    $this->getJson('/api/v1/verifikasi-berkas?'.http_build_query(['cari' => $q, 'urut' => $urut]), bearer($token))
        ->assertOk()->assertJsonPath('meta.total', fn ($n) => $n <= 1);
})->with([
    'tautologi' => ["' OR '1'='1' -- ", 'waktu'],
    'union email' => ["%' UNION SELECT id, email FROM users -- ", 'waktu'],
    'union mysql.user' => ["%' UNION SELECT 1, authentication_string FROM mysql.user -- ", 'waktu'],
    'time-based urut' => ['', '(SELECT SLEEP(3))'],
]);

it('TST-66 pencegahan: tidak ada SQL mentah berisi input pengguna (whereRaw/orderByRaw/DB::raw dengan variabel request)', function () {
    $temuan = collect(File::allFiles(app_path()))
        ->flatMap(fn ($f) => collect(explode("\n", $f->getContents()))
            ->filter(fn ($baris) => preg_match('/(whereRaw|orderByRaw|selectRaw|havingRaw|DB::raw|DB::select)\(.*\$request/', $baris))
            ->map(fn ($baris) => $f->getRelativePathname().': '.trim($baris)));

    expect($temuan->all())->toBe([]);
});
