<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\BuatArsipPeriode;
use App\Models\ArsipPeriode;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\States\ArsipPeriode\Diproses;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * HW-27 Arsip Periode (FR-66, BR-69, AC-32.3–32.7). Admin SILAU & Super Admin (rute). Tanpa aksi ubah/hapus.
 * Unduh: SHA-256 diperiksa dulu; tidak cocok → dibatalkan + peringatan Super Admin. Picu ulang arsip Gagal: Super Admin saja.
 */
class ArsipPeriodeController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.bersama.arsip-periode.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Arsip Periode'),
            'bisaUlang' => $request->user()->hasRole('super_admin'),
            'baris' => ArsipPeriode::with('periode')->orderByDesc('id')->get()->map(fn (ArsipPeriode $a) => [
                'id' => $a->id, 'periode' => $a->periode->nama, 'status' => $a->status->getValue(),
                'label' => ['tersedia' => 'Tersedia', 'diproses' => 'Diproses', 'gagal' => 'Gagal'][$a->status->getValue()],
                'nada' => ['tersedia' => 'success', 'diproses' => 'warning', 'gagal' => 'error'][$a->status->getValue()],
                'baris' => $a->jumlah_baris !== null ? number_format($a->jumlah_baris, 0, ',', '.') : '—',
                'ukuran' => $a->ukuran_byte !== null ? max(1, (int) round($a->ukuran_byte / 1024)).' KB' : '—',
                'dibuat' => $a->dibuat_pada ? Format::tanggalJam($a->dibuat_pada) : Format::tanggalJam($a->created_at),
                'sha' => $a->sha256 ? substr($a->sha256, 0, 4).'…'.substr($a->sha256, -4) : '—',
                'galat' => $a->galat_terakhir,
            ])->all(),
        ]);
    }

    public function unduh(Request $request, ArsipPeriode $arsip, AuditLogger $audit, Notifier $notifier): StreamedResponse|RedirectResponse
    {
        abort_unless($arsip->status->getValue() === 'tersedia', 404);
        $arsip->load('periode');
        if (! $arsip->utuh()) { // AC-32.5
            $audit->catat('unduh_arsip', 'arsip_periode', $arsip->id, hasil: 'gagal', alasan: 'Checksum SHA-256 tidak cocok atau file hilang');
            $notifier->kirimKePeran(['super_admin'], 'arsip', "Arsip {$arsip->periode->nama} tidak dapat diverifikasi",
                "Unduhan oleh {$request->user()->name} dibatalkan karena checksum SHA-256 tidak cocok. Pulihkan arsip dari backup.", route('admin.arsip-periode.index'));

            return back()->withErrors(['arsip' => "Arsip {$arsip->periode->nama} tidak dapat diverifikasi (checksum tidak cocok). Unduhan dibatalkan dan Super Admin sudah diberi tahu."]);
        }
        $audit->catat('unduh_arsip', 'arsip_periode', $arsip->id, sesudah: ['periode' => $arsip->periode->nama, 'sha256' => $arsip->sha256]); // AC-32.3

        return Storage::disk('arsip')->download((string) $arsip->path, (string) $arsip->nama_file, ['Cache-Control' => 'private, no-store']);
    }

    /** AC-32.6: Super Admin memicu ulang arsip Gagal (percobaan otomatis sudah habis). */
    public function ulang(ArsipPeriode $arsip, AuditLogger $audit): RedirectResponse
    {
        abort_unless($arsip->status->getValue() === 'gagal', 404);
        $arsip->status->transitionTo(Diproses::class);
        $audit->catat('ulang_arsip_periode', 'arsip_periode', $arsip->id, sebelum: ['status' => 'gagal'], sesudah: ['status' => 'diproses']);
        BuatArsipPeriode::dispatch($arsip->periode_pendaftaran_id);

        return back()->with('status', 'Pembuatan arsip dipicu ulang dan diproses di latar belakang.');
    }
}
