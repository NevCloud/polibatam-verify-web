<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel `refund_items` (ERD §3.17): satu tagihan hanya boleh menjadi rincian satu refund (UNIQUE tagihan_id, BR-63).
 * Perlu dicocokkan (BR-49) = tagihannya Menunggu Verifikasi saat peminatan dibatalkan (kini Dibatalkan) dan belum diputuskan.
 *
 * @property int $id
 * @property int $refund_id
 * @property int $tagihan_id
 * @property int $nominal_dasar
 * @property bool $disertakan
 * @property string|null $alasan_dikecualikan
 * @property int|null $dicocokkan_oleh
 * @property-read Tagihan $tagihan
 * @property-read Refund $refund
 */
class RefundItem extends Model
{
    protected $table = 'refund_items';

    /** @var list<string> */
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['disertakan' => 'boolean', 'nominal_dasar' => 'integer'];
    }

    /** @return BelongsTo<Refund, $this> */
    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    /** @return BelongsTo<Tagihan, $this> */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function perluDicocokkan(): bool
    {
        return $this->dicocokkan_oleh === null && $this->tagihan->status->getValue() !== 'lunas';
    }
}
