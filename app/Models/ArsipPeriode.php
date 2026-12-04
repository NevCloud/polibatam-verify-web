<?php

namespace App\Models;

use App\States\ArsipPeriode\StatusArsipPeriode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\ModelStates\HasStates;

/**
 * Tabel `arsip_periodes` (ERD). Write-once setelah Tersedia (trigger `trg_arsip_periodes_kunci`, BR-69).
 *
 * @property int $id
 * @property int $periode_pendaftaran_id
 * @property StatusArsipPeriode $status
 * @property string|null $path
 * @property string|null $nama_file
 * @property int|null $jumlah_baris
 * @property array<string, mixed>|null $ringkasan
 * @property int|null $ukuran_byte
 * @property string|null $sha256
 * @property int $percobaan
 * @property string|null $galat_terakhir
 * @property Carbon|null $dibuat_pada
 * @property Carbon|null $diperiksa_pada
 * @property Carbon $created_at
 * @property-read PeriodePendaftaran $periode
 */
class ArsipPeriode extends Model
{
    use HasStates;

    protected $table = 'arsip_periodes';

    /** @var list<string> */
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => StatusArsipPeriode::class,
            'ringkasan' => 'array',
            'dibuat_pada' => 'datetime',
            'diperiksa_pada' => 'datetime',
            'jumlah_baris' => 'integer',
            'ukuran_byte' => 'integer',
            'percobaan' => 'integer',
        ];
    }

    /** @return BelongsTo<PeriodePendaftaran, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePendaftaran::class, 'periode_pendaftaran_id');
    }

    /** AC-32.5: SHA-256 file saat ini cocok dengan yang tersimpan. */
    public function utuh(): bool
    {
        $disk = Storage::disk('arsip');

        return $this->path !== null && $this->sha256 !== null && $disk->exists($this->path) && hash('sha256', (string) $disk->get($this->path)) === $this->sha256;
    }
}
