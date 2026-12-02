<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * HW-45 audit log hanya baca (FR-55, BR-58, NFR-31 UI). Super Admin saja (rute). Tanpa aksi ubah/hapus (append-only,
 * pv_app hanya SELECT & INSERT). Filter: pelaku, aktivitas, entitas, kanal, hasil, rentang tanggal (WIB).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $f = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $request->only(['pelaku', 'aksi', 'entitas', 'kanal', 'hasil', 'dari', 'sampai']))
            + array_fill_keys(['pelaku', 'aksi', 'entitas', 'kanal', 'hasil', 'dari', 'sampai'], '');
        $tanggal = fn (string $t) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) === 1;

        $halaman = AuditLog::query()
            ->when($f['pelaku'] !== '', fn (Builder $q) => $q->whereIn('user_id', DB::table('users')
                ->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($f['pelaku'], '%_\\').'%')->orWhere('email', 'like', '%'.addcslashes($f['pelaku'], '%_\\').'%'))->select('id')))
            ->when($f['aksi'] !== '', fn (Builder $q) => $q->where('aksi', $f['aksi']))
            ->when($f['entitas'] !== '', fn (Builder $q) => $q->where('entitas_type', $f['entitas']))
            ->when($f['kanal'] !== '', fn (Builder $q) => $q->where('kanal', $f['kanal']))
            ->when($f['hasil'] !== '', fn (Builder $q) => $q->where('hasil', $f['hasil']))
            ->when($tanggal($f['dari']), fn (Builder $q) => $q->where('created_at', '>=', Format::wib($f['dari'])->startOfDay()->utc()))
            ->when($tanggal($f['sampai']), fn (Builder $q) => $q->where('created_at', '<=', Format::wib($f['sampai'])->endOfDay()->utc()))
            ->with('user:id,name,email')->orderByDesc('id')->paginate(25, ['*'], 'halaman')->withQueryString();

        return view('admin.superadmin.audit-log.index', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Audit Log'),
            'filter' => $f,
            'pilihan' => [
                'aksi' => AuditLog::query()->distinct()->orderBy('aksi')->pluck('aksi')->all(),
                'entitas' => AuditLog::query()->distinct()->orderBy('entitas_type')->pluck('entitas_type')->all(),
                'kanal' => ['web', 'mobile', 'sistem'],
                'hasil' => ['berhasil', 'gagal', 'ditolak'],
            ],
            'baris' => array_map(fn (AuditLog $l) => [
                'id' => $l->id, 'waktu' => Format::tanggalJam($l->created_at), 'pelaku' => $l->user->name ?? 'Sistem', 'role' => $l->role,
                'aksi' => $l->aksi, 'hasil' => $l->hasil, 'kanal' => $l->kanal, 'entitas' => $l->entitas_type.($l->entitas_id ? ' #'.$l->entitas_id : ''),
                'alasan' => $l->alasan, 'ip' => $l->ip_address,
                'sebelum' => $l->nilai_sebelum ? json_encode($l->nilai_sebelum, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'sesudah' => $l->nilai_sesudah ? json_encode($l->nilai_sesudah, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'hash' => substr((string) $l->hash, 0, 12),
            ], $halaman->items()),
            'paginasi' => $halaman,
        ]);
    }
}
