<?php

namespace App\Events;

use App\Models\PeminatanPeriode;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * PRD kontrak event: dipicu BatalkanPeminatan (P09) setelah transaksi commit.
 * Refund & notifikasi pembatalan sudah dibuat di BatalkanPeminatan; STUB-BE(P12): pendengar notifikasi admin.
 */
class PeminatanDibatalkan implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly PeminatanPeriode $peminatanPeriode) {}
}
