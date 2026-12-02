<?php

use App\Actions\Pendaftaran\BatalkanKedaluwarsa;
use App\Models\AuditLog;
use App\Models\KriteriaChecklist;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\Notifier;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('private');
    $this->sa = buatPengguna('super_admin');
    pasang2fa($this->sa);
    $this->ppPengingat = null; // diisi tagihanPengingat() saat pertama dipakai
});

/** Tagihan formulir milik pendaftar baru, lalu disetel status & jatuh tempo (tanggal WIB). */
function tagihanPengingat(string $status, ?int $hariLagi): Tagihan
{
    test()->ppPengingat ??= tap(bukaPeriode(), fn () => rekeningAktif('formulir'));
    $t = Tagihan::where('pendaftaran_id', pendaftaranBertagihan(test()->ppPengingat, false)->id)->firstOrFail();
    DB::table('tagihans')->where('id', $t->id)->update(['status' => $status,
        'jatuh_tempo' => $hariLagi === null ? null : Format::wib(now())->addDays($hariLagi)->toDateString()]);

    return $t->fresh();
}

function jumlahPengingat(Tagihan $t): int
{
    return DB::table('notifications')->where('notifiable_id', $t->user_id)->where('data', 'like', '%pengingat_tagihan%')->count();
}

it('Uji wajib FR-53: pengingat H-7 & H-1 hanya untuk Belum Bayar/Ditolak ber-jatuh tempo; idempoten per hari', function () {
    $kena = [tagihanPengingat('belum_bayar', 7), tagihanPengingat('ditolak', 1)];
    $tidak = [tagihanPengingat('menunggu_verifikasi', 7), tagihanPengingat('lunas', 1), tagihanPengingat('belum_bayar', null),
        tagihanPengingat('belum_bayar', 3), tagihanPengingat('dibatalkan', 7)];

    Artisan::call('tagihan:kirim-pengingat');
    Artisan::call('tagihan:kirim-pengingat'); // dijalankan ulang di hari yang sama

    foreach ($kena as $t) {
        expect(jumlahPengingat($t))->toBe(1);
    }
    foreach ($tidak as $t) {
        expect(jumlahPengingat($t))->toBe(0);
    }
    expect(DB::table('notifications')->where('notifiable_id', $kena[0]->user_id)->where('data', 'like', '%pengingat_tagihan%')->value('data'))
        ->toContain('7 hari lagi')->toContain($kena[0]->kode_referensi);
});

it('Uji wajib NFR-26: email gagal tidak menghilangkan notifikasi in-app', function () {
    config(['mail.default' => 'gagal', 'mail.mailers.gagal' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);
    $user = User::factory()->create();

    try {
        app(Notifier::class)->kirim($user, 'status_pendaftaran', 'Masuk Kuota', 'Silakan lunasi tagihan formulir.');
    } catch (Throwable) {
        // antrean sync di tes: kegagalan SMTP muncul di sini; di produksi job email gagal sendiri di worker (3 percobaan)
    }

    expect($user->notifications()->sole()->data['judul'])->toBe('Masuk Kuota');
});

it('Uji wajib NFR-40/AE-14: mengubah parameter (7 → 3 hari) langsung memengaruhi perilaku tanpa ubah kode; tercatat', function () {
    rekeningAktif('formulir');
    $p = pendaftaranBertagihan(bukaPeriode());
    DB::table('pendaftarans')->where('id', $p->id)->update(['waktu_masuk_kuota' => now()->subDays(4)]);

    expect(app(BatalkanKedaluwarsa::class)())->toBe(0); // 4 hari < 7 hari
    $this->actingAs($this->sa)->put(route('admin.pengaturan.simpan'), ['nilai' => ['batas_pelunasan_formulir_hari' => '3']])
        ->assertRedirect(route('admin.pengaturan.index'))->assertSessionHasNoErrors();
    app(Pengaturan::class)->segarkan();
    expect(app(BatalkanKedaluwarsa::class)())->toBe(1)->and($p->fresh()->status->getValue())->toBe('dibatalkan');

    $log = AuditLog::where('aksi', 'ubah_pengaturan')->sole();
    expect($log->user_id)->toBe($this->sa->id)->and($log->nilai_sebelum)->toBe(['batas_pelunasan_formulir_hari' => 7])->and($log->nilai_sesudah)->toBe(['batas_pelunasan_formulir_hari' => 3]);
});

it('HW-47: validasi parameter, format NPD, jadwal pengingat; hanya Super Admin', function () {
    $kirim = fn (array $nilai) => $this->actingAs($this->sa)->put(route('admin.pengaturan.simpan'), ['nilai' => $nilai]);
    $kirim(['batas_pelunasan_formulir_hari' => '0'])->assertSessionHasErrors('nilai.batas_pelunasan_formulir_hari');
    $kirim(['format_npd' => 'MC-{TAHUN}'])->assertSessionHasErrors('nilai.format_npd'); // tanpa {URUT4}
    $kirim(['format_npd' => 'MC-{NAMA}-{URUT4}'])->assertSessionHasErrors('nilai.format_npd');
    $kirim(['pengingat_tagihan_hari' => '1, 3, x'])->assertSessionHasErrors('nilai.pengingat_tagihan_hari');
    $kirim(['kode_unik_rentang' => '{"min":1,"maks":9999}', 'urut_npd_2026' => '0'])->assertSessionHasNoErrors(); // kunci tidak boleh diubah diabaikan
    $kirim(['format_npd' => 'MC-{TAHUN}-{KODE_PEMINATAN}-{URUT4}', 'pengingat_tagihan_hari' => '3, 1'])->assertSessionHasNoErrors();

    $pengaturan = app(Pengaturan::class);
    $pengaturan->segarkan();
    expect($pengaturan->get('format_npd'))->toBe('MC-{TAHUN}-{KODE_PEMINATAN}-{URUT4}')->and($pengaturan->get('pengingat_tagihan_hari'))->toBe([3, 1])
        ->and($pengaturan->get('kode_unik_rentang'))->toBe(['min' => 1, 'maks' => 999]);
    $this->actingAs($this->sa)->get(route('admin.pengaturan.index'))->assertOk()->assertSee('MC-'.now()->year.'-TRPL-0001')->assertSee('3, 1');

    foreach (['admin_silau', 'admin_keuangan', 'admin_track'] as $role) {
        $u = buatPengguna($role);
        pasang2fa($u);
        $this->actingAs($u)->get(route('admin.pengaturan.index'))->assertForbidden();
        $this->actingAs($u)->put(route('admin.pengaturan.simpan'), ['nilai' => ['sesi_admin_menit' => '5']])->assertForbidden();
    }
});

it('Uji wajib BR-58/FR-55: audit log hanya baca (tanpa rute/tombol ubah-hapus), filter, hanya Super Admin', function () {
    $this->actingAs($this->sa)->put(route('admin.pengaturan.simpan'), ['nilai' => ['sesi_admin_menit' => '45']]);

    $this->actingAs($this->sa)->get(route('admin.audit-log.index', ['aksi' => 'ubah_pengaturan']))->assertOk()
        ->assertSee('ubah_pengaturan')->assertSee('sesi_admin_menit')->assertDontSee('Hapus')->assertDontSee('>Ubah<', false);
    $this->actingAs($this->sa)->get(route('admin.audit-log.index', ['aksi' => 'tidak_ada']))->assertSee('Tidak ada entri audit');
    $metode = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'admin/audit-log'))->flatMap->methods()->unique()->values()->all();
    expect($metode)->toEqualCanonicalizing(['GET', 'HEAD']);

    $u = buatPengguna('admin_keuangan');
    pasang2fa($u);
    $this->actingAs($u)->get(route('admin.audit-log.index'))->assertForbidden();
});

it('HW-48: Super Admin menambah, mengubah, menonaktifkan kriteria; nonaktif tidak dipakai verifikasi', function () {
    $this->actingAs($this->sa)->post(route('admin.kriteria-checklist.store'), ['jenis_dokumen' => 'ktp', 'teks' => 'Tanggal terbit tercantum', 'urutan' => 9])
        ->assertRedirect(route('admin.kriteria-checklist.index', ['jenis' => 'ktp']))->assertSessionHasNoErrors();
    $k = KriteriaChecklist::where('teks', 'Tanggal terbit tercantum')->sole();
    $this->actingAs($this->sa)->put(route('admin.kriteria-checklist.update', $k), ['teks' => 'Tanggal terbit terbaca', 'urutan' => 8])->assertSessionHasNoErrors();
    $this->actingAs($this->sa)->put(route('admin.kriteria-checklist.status', $k))->assertSessionHasNoErrors();

    $k = $k->fresh();
    expect($k->teks)->toBe('Tanggal terbit terbaca')->and($k->is_active)->toBeFalse()
        ->and(KriteriaChecklist::aktifUntuk('ktp')->pluck('id'))->not->toContain($k->id)
        ->and(AuditLog::whereIn('aksi', ['simpan_kriteria_checklist', 'status_kriteria_checklist'])->count())->toBe(3);
    $this->actingAs($this->sa)->get(route('admin.kriteria-checklist.index', ['jenis' => 'ktp']))->assertOk()->assertSee('Tanggal terbit terbaca')->assertSee('Nonaktif');
    $this->actingAs($this->sa)->post(route('admin.kriteria-checklist.store'), ['jenis_dokumen' => 'paspor', 'teks' => 'x', 'urutan' => 1])->assertSessionHasErrors('jenis_dokumen');

    $silau = buatPengguna('admin_silau');
    pasang2fa($silau);
    $this->actingAs($silau)->get(route('admin.kriteria-checklist.index'))->assertForbidden();
});

it('HW-21/HW-24: dasbor per role memakai data nyata; notifikasi admin', function () {
    rekeningAktif('formulir');
    $p = pendaftaranBertagihan(bukaPeriode(), false);
    $harap = ['super_admin' => 'Dasbor Super Admin', 'admin_silau' => 'Dashboard admin', 'admin_keuangan' => 'Dashboard Keuangan', 'admin_track' => 'Dashboard Admin Track'];
    foreach ($harap as $role => $judul) {
        $u = $role === 'super_admin' ? $this->sa : tap(buatPengguna($role), fn ($x) => pasang2fa($x));
        $this->actingAs($u)->get(route('admin.dasbor'))->assertOk()->assertSee($judul)->assertDontSee('STUB');
    }
    $silau = User::role('admin_silau')->first();
    $this->actingAs($silau)->get(route('admin.dasbor'))->assertSee($p->nomor_pendaftaran)->assertSee('1 pengajuan menunggu verifikasi berkas');

    Notification::fake();
    app(Notifier::class)->kirim($silau, 'arsip', 'Arsip periode tersedia', 'Uji.');
    $this->actingAs($silau)->get(route('admin.notifikasi'))->assertOk()->assertSee('Notifikasi');
    $this->actingAs($silau)->post(route('admin.notifikasi.baca-semua'))->assertRedirect();
    $this->actingAs($p->user)->get(route('admin.notifikasi'))->assertForbidden();
});
