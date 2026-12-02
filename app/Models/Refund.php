<?php

namespace App\Models;

use App\States\Refund\StatusRefund;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * Tabel `refunds` (ERD §3.16). Nominal = jumlah rincian yang disertakan, tanpa kode unik (BR-48).
 *
 * @property int $id
 * @property int $pendaftaran_id
 * @property int $user_id
 * @property string $sebab
 * @property int $nominal
 * @property string|null $nama_bank
 * @property string|null $no_rekening_terenkripsi
 * @property string|null $nama_pemilik_rekening
 * @property StatusRefund $status
 * @property string|null $alasan_ditolak
 * @property string|null $bukti_transfer_path
 * @property Carbon|null $selesai_pada
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Pendaftaran $pendaftaran
 * @property-read Collection<int, RefundItem> $items
 */
class Refund extends Model
{
    use HasStates;

    public const SEBAB = ['peminatan_dibatalkan' => 'Peminatan dibatalkan']; // BR-47, K-42 (tanpa Tidak Tertampung)

    protected $table = 'refunds';

    /** @var list<string> */
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => StatusRefund::class,
            'no_rekening_terenkripsi' => 'encrypted', // AE-06, BR-50
            'nominal' => 'integer',
            'selesai_pada' => 'datetime',
        ];
    }

    /** AE-06: nomor rekening utuh tidak ikut serialisasi. */
    protected $hidden = ['no_rekening_terenkripsi'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Pendaftaran, $this> */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    /** @return HasMany<RefundItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RefundItem::class)->orderBy('id');
    }

    /** ID tampilan Figma HW-19/30 "RF-2026-0007" [ASUMSI A-96]: tahun dibuat + id, tanpa kolom baru. */
    public function kode(): string
    {
        return sprintf('RF-%d-%04d', $this->created_at->year, $this->id);
    }

    /** BR-50: tersamar kecuali 4 digit terakhir. */
    public function rekeningTersamar(): ?string
    {
        $nomor = $this->no_rekening_terenkripsi;

        return $nomor ? '••••'.substr($nomor, -4) : null;
    }

    public function sudahAkhir(): bool
    {
        return in_array($this->status->getValue(), ['selesai', 'ditolak'], true);
    }
}
