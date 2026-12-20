<?php

namespace Tests\Ppl;

use App\Models\KriteriaChecklist;
use App\Models\PeminatanPeriode;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Data awal bersama untuk tes Praktikum PPL: seeder, periode dibuka, rekening formulir aktif.
 * Memakai helper global tests/Pest.php (bukaPeriode, rekeningAktif, buatPengguna).
 */
trait SiapkanDataPpl
{
    protected PeminatanPeriode $pp;

    protected function siapkanData(): void
    {
        $this->seed();
        Storage::fake('private');
        Notification::fake();
        $this->pp = bukaPeriode();
        rekeningAktif('formulir');
    }

    /** Token Sanctum untuk admin dengan role tertentu, seperti token hasil login mobile. */
    protected function tokenAdmin(string $role): string
    {
        return buatPengguna($role)->createToken('Pixel Uji PPL')->plainTextToken;
    }

    /** @return array<string, string> */
    protected function bearer(string $token): array
    {
        app('auth')->forgetGuards(); // guard Sanctum menyimpan pengguna dari permintaan sebelumnya

        return ['Authorization' => "Bearer {$token}"];
    }

    /** @return list<int> ID semua kriteria checklist aktif untuk jenis dokumen. */
    protected function kriteria(string $jenis): array
    {
        return KriteriaChecklist::aktifUntuk($jenis)->pluck('id')->all();
    }

    protected function admin(string $role): User
    {
        return buatPengguna($role);
    }
}
