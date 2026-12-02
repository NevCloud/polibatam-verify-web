<?php

namespace App\Http\Controllers\Web\Keuangan;

use App\Actions\Pendaftaran\UnggahDokumen;
use App\Actions\Refund\ProsesRefund;
use App\Http\Controllers\Controller;
use App\Http\Requests\Peserta\UnggahDokumenRequest;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Pengaturan;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use App\Support\Ui\TampilanRefund;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * HW-30 daftar & HW-31 proses refund (FR-44, BR-49–BR-51, AC-20.1–20.6). Admin Keuangan & Super Admin (rute).
 * Nomor rekening tersamar; tombol "Buka rekening lengkap" (POST) menampilkan nomor utuh sekali dan mencatat audit (BR-50, AC-20.3).
 */
class RefundController extends Controller
{
    public const TAB = ['semua' => 'Semua', 'menunggu_data_rekening' => 'Menunggu Data Rekening', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    private const RELASI = ['pendaftaran.peminatanPeriode.peminatan', 'user', 'items.tagihan'];

    public function index(Request $request): View
    {
        $tab = array_key_exists($t = (string) $request->query('tab'), self::TAB) ? $t : 'semua';
        $jumlah = Refund::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');

        return view('admin.keuangan.refund.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Refund'),
            'tab' => $tab,
            'tabTersedia' => self::TAB,
            'jumlahTab' => collect(self::TAB)->map(fn ($_, string $k) => (int) ($k === 'semua' ? $jumlah->sum() : ($jumlah[$k] ?? 0)))->all(),
            'baris' => Refund::with(self::RELASI)->when($tab !== 'semua', fn ($q) => $q->where('status', $tab))
                ->orderByRaw("FIELD(status, 'diproses', 'menunggu_data_rekening', 'selesai', 'ditolak')")->latest('id')->limit(200)->get()
                ->map(fn (Refund $r) => TampilanRefund::baris($r, 'admin.refund.show') + ['perlu_tindakan' => $r->status->getValue() === 'diproses'])->all(),
        ]);
    }

    public function show(Request $request, Refund $refund): View
    {
        return $this->tampil($request, $refund, null);
    }

    /** BR-50, AC-20.3: nomor lengkap hanya lewat aksi ini (rute: Admin Keuangan & Super Admin) dan selalu tercatat. */
    public function rekeningLengkap(Request $request, Refund $refund, AuditLogger $audit): View
    {
        abort_if($refund->no_rekening_terenkripsi === null, 404);
        $audit->catat('akses_rekening_lengkap', 'refund', $refund->id, sesudah: ['bank' => $refund->nama_bank]);

        return $this->tampil($request, $refund, $refund->no_rekening_terenkripsi);
    }

    public function cocokkan(Request $request, Refund $refund, RefundItem $item, ProsesRefund $proses): RedirectResponse
    {
        abort_unless($item->refund_id === $refund->id, 404);
        /** @var User $admin */
        $admin = $request->user();
        $ditemukan = $request->input('keputusan') === 'ditemukan';
        $r = $proses->cocokkan($item, $ditemukan, $request->input('alasan'), $admin);

        return to_route('admin.refund.show', $refund)->with('status', $r->status->getValue() === 'ditolak'
            ? 'Seluruh rincian dikecualikan: refund otomatis Ditolak dan penerima diberi notifikasi.'
            : ($ditemukan ? 'Pembayaran ditemukan di mutasi; rincian disertakan.' : 'Rincian dikecualikan dari refund; alasan tercatat.'));
    }

    public function selesai(UnggahDokumenRequest $request, Refund $refund, ProsesRefund $proses): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $proses->selesai($refund, $request->file('berkas'), $admin);

        return to_route('admin.refund.index')->with('status', "{$refund->kode()} ditandai Selesai; penerima diberi notifikasi.");
    }

    /** Bukti transfer refund lewat URL bertanda tangan ≤ 15 menit (NFR-07c, NFR-12). */
    public function bukti(Refund $refund): StreamedResponse
    {
        abort_unless($refund->bukti_transfer_path && Storage::disk(UnggahDokumen::DISK)->exists($refund->bukti_transfer_path), 404);

        return Storage::disk(UnggahDokumen::DISK)->response($refund->bukti_transfer_path, 'bukti-'.$refund->kode(), [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function tampil(Request $request, Refund $refund, ?string $nomorLengkap): View
    {
        $refund->load(self::RELASI);
        $rincian = TampilanRefund::rincian($refund);

        return view('admin.keuangan.refund.show', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Refund'),
            'refund' => TampilanRefund::baris($refund, 'admin.refund.show') + [
                'status_kode' => $refund->status->getValue(),
                'alasan_ditolak' => $refund->alasan_ditolak,
                'nama_bank' => $refund->nama_bank,
                'pemilik' => $refund->nama_pemilik_rekening,
                'nomor' => $nomorLengkap ?? $refund->rekeningTersamar(),
                'nomor_lengkap' => $nomorLengkap !== null,
                'ada_rekening' => $refund->no_rekening_terenkripsi !== null,
                'nomor_pendaftaran' => $refund->pendaftaran->nomor_pendaftaran,
                'selesai' => $refund->selesai_pada ? Format::tanggalJam($refund->selesai_pada) : null,
                'bukti' => $refund->bukti_transfer_path ? URL::temporarySignedRoute('admin.refund.bukti', now()->addMinutes(15), ['refund' => $refund->id]) : null,
            ],
            'rincian' => $rincian,
            'adaPerluCocok' => in_array(true, array_column($rincian, 'perlu_dicocokkan'), true),
            'batasUnggah' => UnggahDokumenRequest::ukuranTeks(app(Pengaturan::class)->int('ukuran_maks_unggah_kb')),
        ]);
    }
}
