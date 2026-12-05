<?php

namespace App\Actions\Pengaturan;

use App\Models\Dokumen;
use App\Models\KriteriaChecklist;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HW-48 (K-39, A-64): kriteria checklist per jenis dokumen. Super Admin saja. Tanpa hapus: kriteria lama tetap terbaca
 * di riwayat verifikasi yang sudah ada, jadi kriteria dinonaktifkan, bukan dihapus. Setiap perubahan tercatat di audit log.
 */
class KelolaKriteria
{
    public function __construct(private AuditLogger $audit) {}

    /** @param  array{jenis_dokumen?: string, teks: string, urutan: int}  $data */
    public function simpan(array $data, ?KriteriaChecklist $kriteria, User $admin): KriteriaChecklist
    {
        abort_unless($admin->hasRole('super_admin'), 403);
        $jenis = $kriteria->jenis_dokumen ?? ($data['jenis_dokumen'] ?? '');
        if (! isset(Dokumen::JENIS[$jenis])) {
            throw ValidationException::withMessages(['jenis_dokumen' => 'Jenis dokumen tidak dikenal.']);
        }

        return DB::transaction(function () use ($data, $kriteria, $jenis, $admin) {
            $sebelum = $kriteria?->only(['teks', 'urutan']);
            $k = $kriteria ?? new KriteriaChecklist(['jenis_dokumen' => $jenis, 'is_active' => true]);
            $k->fill(['teks' => trim($data['teks']), 'urutan' => $data['urutan']])->save();
            $this->audit->catat('simpan_kriteria_checklist', 'kriteria_checklist', $k->id, sebelum: $sebelum,
                sesudah: $k->only(['jenis_dokumen', 'teks', 'urutan']), pelaku: $admin);

            return $k;
        });
    }

    public function status(KriteriaChecklist $kriteria, bool $aktif, User $admin): KriteriaChecklist
    {
        abort_unless($admin->hasRole('super_admin'), 403);

        return DB::transaction(function () use ($kriteria, $aktif, $admin) {
            $sebelum = (bool) $kriteria->is_active;
            $kriteria->update(['is_active' => $aktif]);
            $this->audit->catat('status_kriteria_checklist', 'kriteria_checklist', $kriteria->id,
                sebelum: ['is_active' => $sebelum], sesudah: ['is_active' => $aktif], pelaku: $admin);

            return $kriteria;
        });
    }
}
